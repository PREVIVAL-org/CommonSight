<?php

declare(strict_types=1);

namespace CommonSight\Tests\Sdk;

use CommonSight\Model\Item\NewsItem;
use CommonSight\Model\Item\NewsMatch;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\PluginStore;
use CommonSight\Sdk\News\FeedEntry;
use CommonSight\Sdk\News\ModelTopicAssignment;
use CommonSight\Sdk\News\NewsFeed;
use CommonSight\Sdk\News\NewsMapper;
use CommonSight\Sdk\News\NewsTopicClassifier;
use CommonSight\Sdk\News\NewsTopicPrompt;
use CommonSight\Sdk\Plugin\Diagnostic;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Text\SafeUrl;
use CommonSight\Tests\Support\FailingPluginStore;
use CommonSight\Tests\Support\Fixtures;
use CommonSight\Tests\Support\InMemoryPluginStore;
use CommonSight\Tests\Support\ScriptedLanguageModel;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** Q-NE-07 to Q-NE-11: the topics of the news assigned by the language model, with the keywords as fallback. */
final class NewsModelTest extends TestCase
{
    private const SHOTS = 'Schüsse in Berlin-Neukölln';
    private const INJURED = 'Zwei Menschen verletzt';
    private const SPACEX = 'SpaceX fängt Riesen-Rakete Starship erstmals wieder auf';
    private const POWER = 'Stromausfall in Graz';
    private const RUN = '2026-12-13T10:00:00Z';

    private ScriptedLanguageModel $model;
    private PluginStore $store;
    /** @var list<Diagnostic> */
    private array $diagnostics = [];

    protected function setUp(): void
    {
        $this->model = new ScriptedLanguageModel();
        $this->store = new InMemoryPluginStore();
    }

    // Q-NE-07: the words the model named

    #[Group('Q-NE-07')]
    public function testQNE07AC09TC01TheWordsOfTheModel(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse', 'verletzt']);

        $items = $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);

        self::assertSame([['Schüsse', 'title'], ['verletzt', 'description']], self::wordsOf($items[self::SHOTS]));
    }

    #[Group('Q-NE-07')]
    public function testQNE07AC09TC02OtherLetterCaseKeepsTheSpellingOfTheText(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['SCHÜSSE', 'Schüsse']);

        $items = $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);

        self::assertSame([['Schüsse', 'title']], self::wordsOf($items[self::SHOTS]));
    }

    #[Group('Q-NE-07')]
    public function testQNE07AC09TC03AtMostFiveInReadingOrder(): void
    {
        $title = 'Krieg: Russland greift Ukraine mit Drohnen und Raketen an';
        $this->model->answers($title, 'conflict', ['NATO', 'Krieg', 'Russland', 'Ukraine', 'Drohnen', 'Raketen']);

        $items = $this->fetch([self::entry('n1', $title, 'NATO berät über die Lage')]);

        self::assertSame([['Krieg', 'title'], ['Russland', 'title'], ['Ukraine', 'title'], ['Drohnen', 'title'], ['Raketen', 'title']], self::wordsOf($items[$title]));
    }

    #[Group('Q-NE-07')]
    public function testQNE07AC09TC04AWordNotInTheTextIsLeftOut(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse', 'Schießerei']);

        $items = $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);

        self::assertSame([['Schüsse', 'title']], self::wordsOf($items[self::SHOTS]));
    }

    #[Group('Q-NE-07')]
    public function testQNE07AC10OnlyWordsNotInTheTextMakeTheAnswerInvalid(): void
    {
        foreach (['TC01' => ['Schießerei'], 'TC02' => ['Schüss'], 'TC03' => []] as $case => $words) {
            $this->setUp();
            $this->model->answers(self::SHOTS, 'conflict', $words);

            $items = $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);

            self::assertArrayNotHasKey(self::SHOTS, $items, 'Q-NE-07.AC10.' . $case . ': keywords apply, and there is none');
        }
    }

    // Q-NE-08: the model assigns, the keywords are the fallback

    #[Group('Q-NE-08')]
    public function testQNE08AC01TC01ATopicWithoutKeyword(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);

        $items = $this->fetch([self::entry('n1', self::SHOTS)]);

        self::assertSame('conflict', $items[self::SHOTS]->category->value);
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC01TC02AnotherTopic(): void
    {
        $this->model->answers('SRG von Cybervorfall betroffen', 'infrastructure', ['Cybervorfall']);

        $items = $this->fetch([self::entry('n1', 'SRG von Cybervorfall betroffen')]);

        self::assertSame('infrastructure', $items['SRG von Cybervorfall betroffen']->category->value);
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC01TC03TheModelBeatsThePrecedenceOfTheKeywords(): void
    {
        $title = 'Stromausfall nach Raketenangriff in Kiew';
        $this->model->answers($title, 'conflict', ['Raketenangriff']);

        $items = $this->fetch([self::entry('n1', $title)]);

        self::assertSame('conflict', $items[$title]->category->value);
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC02TC01NoTopicDespiteAKeyword(): void
    {
        $this->model->answers(self::SPACEX, 'none');

        self::assertSame([], $this->fetch([self::entry('n1', self::SPACEX)]));
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC03WithoutAModelTheKeywordsApply(): void
    {
        $this->model = new ScriptedLanguageModel(configured: false);

        $items = $this->fetch([self::entry('n1', self::SPACEX), self::entry('n2', self::SHOTS)]);

        self::assertSame('conflict', $items[self::SPACEX]->category->value, 'TC01');
        self::assertSame([['Riesen-Rakete', 'title']], self::wordsOf($items[self::SPACEX]), 'TC01');
        self::assertArrayNotHasKey(self::SHOTS, $items, 'TC02');
        self::assertSame([], $this->model->sent, 'nothing is asked');
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC04AFailedRequestGivesTheKeywords(): void
    {
        foreach (['TC01' => 'serverError: HTTP 500', 'TC02' => 'limit reached: 1000 requests per UTC day'] as $case => $cause) {
            $this->setUp();
            $this->model->answers(self::SHOTS, 'conflict', ['Schüsse'])->failsWith($cause);

            $items = $this->fetch([self::entry('n1', self::SPACEX), self::entry('n2', self::SHOTS)]);

            self::assertSame(['conflict', [['Riesen-Rakete', 'title']]], [$items[self::SPACEX]->category->value, self::wordsOf($items[self::SPACEX])], $case);
            self::assertArrayNotHasKey(self::SHOTS, $items, $case);
        }
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC05TC01AMissingNoticeGetsTheKeywords(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);

        $items = $this->fetch([self::entry('n1', self::SHOTS), self::entry('n2', self::POWER)]);

        self::assertSame('conflict', $items[self::SHOTS]->category->value);
        self::assertSame(['infrastructure', [['Stromausfall', 'title']]], [$items[self::POWER]->category->value, self::wordsOf($items[self::POWER])]);
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC05TC02AnUnknownTopicGetsTheKeywords(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse'])->answers(self::POWER, 'sport', ['Stromausfall']);

        $items = $this->fetch([self::entry('n1', self::SHOTS), self::entry('n2', self::POWER)]);

        self::assertSame('conflict', $items[self::SHOTS]->category->value);
        self::assertSame('infrastructure', $items[self::POWER]->category->value);
    }

    #[Group('Q-NE-08')]
    public function testQNE08AC05TC03InvalidWordsGiveTheKeywords(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse'])->answers(self::POWER, 'infrastructure', ['Blackout']);

        $items = $this->fetch([self::entry('n1', self::SHOTS), self::entry('n2', self::POWER)]);

        self::assertSame('conflict', $items[self::SHOTS]->category->value);
        self::assertSame(['infrastructure', [['Stromausfall', 'title']]], [$items[self::POWER]->category->value, self::wordsOf($items[self::POWER])]);
    }

    // Q-NE-09: the definitions of the topics

    #[Group('Q-NE-09')]
    public function testQNE09AC01TC01TheDefinitionsWordForWord(): void
    {
        $question = (new NewsTopicPrompt())->question([self::entry('n1', self::POWER)]);

        self::assertStringContainsString(self::definitionsInTheRequirements(), $question->instruction);
    }

    #[Group('Q-NE-09')]
    public function testQNE09AC01TC02TheAllowedAnswers(): void
    {
        $question = (new NewsTopicPrompt())->question([self::entry('n1', self::POWER)]);

        foreach (['infrastructure', 'weather', 'conflict', 'none'] as $answer) {
            self::assertStringContainsString('`' . $answer . '`', $question->instruction);
        }
    }

    // Q-NE-10: each notice once

    #[Group('Q-NE-10')]
    public function testQNE10AC01TheKeptAnswerIsUsed(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);
        $this->fetch([self::entry('n1', self::SHOTS)]);

        foreach (['TC01' => '2026-12-13T10:05:00Z', 'TC02' => '2026-12-20T09:59:59Z'] as $case => $now) {
            $items = $this->fetch([self::entry('n1', self::SHOTS, '', $now)], $now);

            self::assertCount(1, $this->model->sent, $case . ': not sent again');
            self::assertSame(['conflict', [['Schüsse', 'title']]], [$items[self::SHOTS]->category->value, self::wordsOf($items[self::SHOTS])], $case);
        }
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC02TC01AKeptNoTopicStaysDropped(): void
    {
        $this->model->answers(self::SPACEX, 'none');
        $this->fetch([self::entry('n1', self::SPACEX)]);

        $items = $this->fetch([self::entry('n1', self::SPACEX, '', '2026-12-13T10:05:00Z')], '2026-12-13T10:05:00Z');

        self::assertSame([], $items);
        self::assertCount(1, $this->model->sent);
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC03AChangedNoticeIsSentAgain(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);
        $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);
        $later = '2026-12-13T10:05:00Z';

        $this->fetch([self::entry('n1', self::SHOTS . ': Täter gefasst', self::INJURED, $later)], $later);
        self::assertSame([self::SHOTS . ': Täter gefasst'], $this->model->sent[1], 'TC01: title changed');

        $this->fetch([self::entry('n1', self::SHOTS, 'Drei Menschen verletzt', $later)], $later);
        self::assertSame([self::SHOTS], $this->model->sent[2], 'TC02: description changed');

        $this->fetch([self::entry('n2', self::SHOTS, self::INJURED, $later)], $later);
        self::assertSame([self::SHOTS], $this->model->sent[3], 'TC03: other id, same text');
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC04TC01AfterSevenDaysItIsSentAgain(): void
    {
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);
        $this->fetch([self::entry('n1', self::SHOTS)]);
        $later = '2026-12-20T10:00:00Z';

        $this->fetch([self::entry('n1', self::SHOTS, '', $later)], $later);

        self::assertCount(2, $this->model->sent);
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC05TC01AfterFailedRequestsItIsStillSent(): void
    {
        $this->model->failsWith('serverError: HTTP 500');
        for ($run = 1; $run <= 5; ++$run) {
            $this->runAt($run, [self::entry('n1', self::SHOTS)]);
        }
        $this->model->failsWith(null)->answers(self::SHOTS, 'conflict', ['Schüsse']);

        $items = $this->runAt(6, [self::entry('n1', self::SHOTS)]);

        self::assertCount(6, $this->model->sent);
        self::assertSame('conflict', $items[self::SHOTS]->category->value);
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC06TC01AfterThreeMissingAnswersItIsNotSentAgain(): void
    {
        for ($run = 1; $run <= 3; ++$run) {
            $this->runAt($run, [self::entry('n1', self::SHOTS)]);
        }

        $items = $this->runAt(4, [self::entry('n1', self::SHOTS)]);

        self::assertCount(3, $this->model->sent);
        self::assertSame([], $items, 'keywords: none');
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC06TC02AfterTwoMissingAnswersItIsSent(): void
    {
        $this->runAt(1, [self::entry('n1', self::SHOTS)]);
        $this->runAt(2, [self::entry('n1', self::SHOTS)]);

        $this->runAt(3, [self::entry('n1', self::SHOTS)]);

        self::assertCount(3, $this->model->sent);
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC06TC03MissingAndInvalidCountTogether(): void
    {
        $this->runAt(1, [self::entry('n1', self::SHOTS)]);
        $this->model->answers(self::SHOTS, 'sport', ['Schüsse']);
        $this->runAt(2, [self::entry('n1', self::SHOTS)]);
        $this->model->answers(self::SHOTS, 'conflict', ['Schießerei']);
        $this->runAt(3, [self::entry('n1', self::SHOTS)]);

        $this->runAt(4, [self::entry('n1', self::SHOTS)]);

        self::assertCount(3, $this->model->sent);
    }

    // Q-NE-11: what is sent

    #[Group('Q-NE-10')]
    public function testQNE10AC07TC01AStoreThatCannotBeWrittenStillDeliversTheNotices(): void
    {
        $this->store = new FailingPluginStore(read: false, write: true);
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);

        $items = $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);

        self::assertSame([[self::SHOTS]], $this->model->sent);
        self::assertSame(['conflict', [['Schüsse', 'title']]], [$items[self::SHOTS]->category->value, self::wordsOf($items[self::SHOTS])]);
        self::assertSame([['warning', 'news.topicMemoryFailed']], $this->events());
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC07TC02AStoreThatCannotBeReadStillDeliversTheNotices(): void
    {
        $this->store = new FailingPluginStore(read: true, write: false);
        $this->model->answers(self::SHOTS, 'conflict', ['Schüsse']);

        $items = $this->fetch([self::entry('n1', self::SHOTS, self::INJURED)]);

        self::assertSame([[self::SHOTS]], $this->model->sent);
        self::assertSame('conflict', $items[self::SHOTS]->category->value);
        self::assertSame([['warning', 'news.topicMemoryFailed']], $this->events());
    }

    #[Group('Q-NE-10')]
    public function testQNE10AC07TC03AFailingStoreAndAFailingModelGiveTheKeywords(): void
    {
        $this->store = new FailingPluginStore(read: true, write: true);
        $this->model->failsWith('serverError: HTTP 500');

        $items = $this->fetch([self::entry('n2', self::SPACEX)]);

        self::assertSame(['conflict', [['Riesen-Rakete', 'title']]], [$items[self::SPACEX]->category->value, self::wordsOf($items[self::SPACEX])]);
        self::assertContains(['warning', 'news.topicMemoryFailed'], $this->events());
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC01TC01AtMost25NewestFirst(): void
    {
        $entries = self::numbered(30);
        foreach ($entries as $entry) {
            $this->model->answers($entry->title, 'none');
        }

        $this->fetch($entries);
        self::assertSame(self::titles(6, 30), self::sorted($this->model->sent[0]), 'run 1');

        $this->fetch($entries);
        self::assertSame(self::titles(1, 5), self::sorted($this->model->sent[1]), 'run 2');
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC01TC02Exactly25(): void
    {
        $this->fetch(self::numbered(25));

        self::assertCount(1, $this->model->sent);
        self::assertSame(self::titles(1, 25), self::sorted($this->model->sent[0]));
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC01TC03TwentySix(): void
    {
        $this->fetch(self::numbered(26));

        self::assertCount(1, $this->model->sent);
        self::assertSame(self::titles(2, 26), self::sorted($this->model->sent[0]));
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC02NoRequestWithoutNotices(): void
    {
        foreach (self::numbered(5) as $entry) {
            $this->model->answers($entry->title, 'none');
        }
        $this->fetch(self::numbered(5));

        $this->fetch(self::numbered(5));
        self::assertCount(1, $this->model->sent, 'TC01: all kept');

        $this->fetch([]);
        self::assertCount(1, $this->model->sent, 'TC02: empty feed');
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC03TC01OnlyKeywordCandidates(): void
    {
        $this->model->answers(self::SPACEX, 'none')->answers(self::SHOTS, 'conflict', ['Schüsse']);

        $items = $this->fetch([self::entry('n1', self::SPACEX), self::entry('n2', self::SHOTS)], self::RUN, 'keywordMatches');

        self::assertSame([[self::SPACEX]], $this->model->sent);
        self::assertSame([], $items);
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC04TC01AllIsSentByDefault(): void
    {
        $this->fetch([self::entry('n1', self::SPACEX), self::entry('n2', self::SHOTS)]);

        self::assertSame([self::SHOTS, self::SPACEX], self::sorted($this->model->sent[0]));
    }

    /** @return list<array{string, string}> level and event of the diagnostics of the last run */
    private function events(): array
    {
        return array_map(static fn(Diagnostic $d): array => [$d->level, $d->event], $this->diagnostics);
    }

    /**
     * One run of a news source: the records go through the assignment, then the mapper.
     *
     * @param list<FeedEntry> $entries
     * @return array<string, NewsItem> the items by title
     */
    private function fetch(array $entries, string $now = self::RUN, string $scope = 'all'): array
    {
        $at = UtcInstant::fromIso($now);
        [$records, $this->diagnostics] = (new ModelTopicAssignment($this->model, $this->store, $scope))->apply($entries, $at);
        $mapper = new NewsMapper(new NewsTopicClassifier(), new SafeUrl(), new NewsFeed('news-test', 'test', 'Test', 'https://example.org/feed'));
        $items = [];
        foreach ($records as $record) {
            $item = $mapper->map($record, new ParseContext(Scope::Global, $at));
            if ($item instanceof NewsItem) {
                $items[$item->common->title] = $item;
            }
        }

        return $items;
    }

    /**
     * Run number $run, five minutes after the one before; the notices are published shortly before it.
     *
     * @param list<FeedEntry> $entries
     * @return array<string, NewsItem>
     */
    private function runAt(int $run, array $entries): array
    {
        $now = UtcInstant::fromIso(self::RUN)->plusSeconds(($run - 1) * 300);

        return $this->fetch(array_map(static fn(FeedEntry $e): FeedEntry => new FeedEntry($e->id, $e->title, $e->description, $e->link, $now->plusSeconds(-60)), $entries), $now->toIso());
    }

    /** A notice published ten minutes before the given time. */
    private static function entry(string $id, string $title, string $description = '', string $before = self::RUN): FeedEntry
    {
        return new FeedEntry($id, $title, $description, 'https://example.org/' . $id, UtcInstant::fromIso($before)->plusSeconds(-600));
    }

    /**
     * Notices "Meldung 01" ... newest last: "Meldung 30" is the newest.
     *
     * @return list<FeedEntry>
     */
    private static function numbered(int $count): array
    {
        $entries = [];
        for ($i = 1; $i <= $count; ++$i) {
            $entries[] = new FeedEntry(sprintf('n%02d', $i), sprintf('Meldung %02d', $i), '', 'https://example.org/' . $i, UtcInstant::fromIso(self::RUN)->plusSeconds(-3600 + $i * 60));
        }

        return $entries;
    }

    /** @return list<string> */
    private static function titles(int $from, int $to): array
    {
        return array_map(static fn(int $i): string => sprintf('Meldung %02d', $i), range($from, $to));
    }

    /**
     * @param list<string> $titles
     * @return list<string>
     */
    private static function sorted(array $titles): array
    {
        sort($titles);

        return $titles;
    }

    /** @return list<array{string, string}> */
    private static function wordsOf(NewsItem $item): array
    {
        return array_map(static fn(NewsMatch $m): array => [$m->word, $m->in], $item->matches);
    }

    /** Q-NE-09 as approved in doc/REQUIREMENTS.md, from the definition of Infrastruktur to "no topic". */
    private static function definitionsInTheRequirements(): string
    {
        $requirements = (string) file_get_contents(dirname(Fixtures::backendDir()) . '/doc/REQUIREMENTS.md');
        self::assertSame(1, preg_match('/^\| Q-NE-09 \|.*?as written here\): (.*?) \| SHOULD/m', $requirements, $found));

        return $found[1];
    }
}
