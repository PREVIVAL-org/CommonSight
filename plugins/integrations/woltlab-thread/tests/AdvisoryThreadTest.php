<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration\Tests;

use CommonSight\Model\Decoded;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Plugin\WoltlabThreadIntegration\ForumClient;
use CommonSight\Plugin\WoltlabThreadIntegration\ForumSettings;
use CommonSight\Plugin\WoltlabThreadIntegration\ThreadWriter;
use CommonSight\Plugin\WoltlabThreadIntegration\WoltlabThread;
use CommonSight\Plugin\WoltlabThreadIntegration\WoltlabThreadFactory;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\ActionFailure;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Threads for IT security entries and the states of several items in one call
 * (doc/testcases/X-WT-10.testcases.md, X-WT-10 to X-WT-13); the forum package is a fake here.
 */
final class AdvisoryThreadTest extends TestCase
{
    private const FORUM = 'https://previval.org/forum/';
    private const ENDPOINT = self::FORUM . 'index.php?commonsight-thread/';
    private const SECRET = 'geheim-geheim-geheim-geheim-geheim-1';
    private const SESSION = 'c2lnbmF0dXJl-AQIDBAUGBwgJCgsMDQ4PEBESExQV';
    private const SETTINGS = ['forumUrl' => self::FORUM, 'board' => 69, 'advisoryBoard' => 70, 'secret' => self::SECRET, 'cookie' => 'wsc_user_session'];
    private const E1 = 'bsi-buergercert:2026-0815';
    private const E2 = 'bsi-buergercert:2026-0816';
    private const KEY1 = 'DE|itsecurity|' . self::E1;
    private const KEY2 = 'DE|itsecurity|' . self::E2;
    private const THREAD = 'https://previval.org/forum/index.php?thread/4712/';
    private const E1_LINK = 'https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1';

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
    }

    // X-WT-10: the action for IT security entries and its board

    #[Group('X-WT-10.AC01.TC01')]
    public function testXWT10AC01TC01WithABoardForEntriesTwoActionsAreOffered(): void
    {
        $factory = new WoltlabThreadFactory();
        $offered = $factory->offered(Decoded::of(self::SETTINGS));
        $actions = array_values(array_filter($factory->describe()->actions, static fn(ActionDescription $a): bool => in_array($a->id, $offered, true)));

        self::assertSame(
            [['thread', 'warnings', 'warning'], ['advisory-thread', 'itsecurity', 'advisory']],
            array_map(static fn(ActionDescription $a): array => [$a->id, $a->layer, $a->kind], $actions),
        );
        $texts = json_decode((string) file_get_contents(__DIR__ . '/../messages/de.json'), true);
        foreach ($actions as $action) {
            self::assertSame('Thema im Forum erstellen', $texts[$action->label->key]);
            self::assertSame('Im Forum posten', $texts[$action->confirmLabel?->key ?? '']);
        }
    }

    #[Group('X-WT-10.AC02.TC01')]
    public function testXWT10AC02TC01WithoutTheSettingOnlyTheActionForWarningsIsOffered(): void
    {
        $settings = self::SETTINGS;
        unset($settings['advisoryBoard']);

        self::assertSame(['thread'], (new WoltlabThreadFactory())->offered(Decoded::of($settings)));
    }

    #[Group('X-WT-10.AC03.TC01')]
    public function testXWT10AC03TC01TheThreadOfAnEntryGoesToTheBoardForEntries(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"' . self::THREAD . '"}');

        $state = $this->thread()->run('advisory-thread', $this->entry());

        self::assertCount(1, $this->http->requests);
        $call = $this->call(0);
        self::assertSame(['create', 70, self::KEY1], [$call['op'], $call['board'], $call['key']]);
        self::assertSame(ActionState::DONE, $state->state);
        self::assertSame(self::THREAD, $state->resultLink);
        self::assertSame('integration.woltlab-thread.open', $state->linkText?->key);
        self::assertSame('integration.woltlab-thread.created', $state->confirmationMessage?->key);
    }

    #[Group('X-WT-10.AC03.TC02')]
    public function testXWT10AC03TC02TheThreadOfAWarningStaysInItsBoard(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"' . self::THREAD . '"}');

        $this->thread()->run('thread', $this->warning('geosphere:w1'));

        $call = $this->call(0);
        self::assertSame(['create', 69, 'AT|warnings|geosphere:w1'], [$call['op'], $call['board'], $call['key']]);
    }

    #[Group('X-WT-10.AC03.TC03')]
    public function testXWT10AC03TC03TheStateOfAnEntryIsAskedForItsBoard(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"available"}');

        $state = $this->thread()->state('advisory-thread', $this->entry());

        self::assertSame(ActionState::AVAILABLE, $state->state);
        self::assertSame(['state', 70], [$this->call(0)['op'], $this->call(0)['board']]);
    }

    #[Group('X-WT-10.AC03.TC04')]
    public function testXWT10AC03TC04LimitAndPermissionHoldForEntries(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"refused","reason":"limit"}');
        $limit = $this->thread()->run('advisory-thread', $this->entry());
        $this->http = new FakeHttpClient();
        $this->http->respond(self::ENDPOINT, '{"state":"refused","reason":"permission"}');
        $permission = $this->thread()->run('advisory-thread', $this->entry());

        self::assertSame([ActionState::UNAVAILABLE, 'integration.woltlab-thread.refused.limit'], [$limit->state, $limit->message?->key]);
        self::assertSame([ActionState::UNAVAILABLE, 'integration.woltlab-thread.refused.permission'], [$permission->state, $permission->message?->key]);
        $texts = json_decode((string) file_get_contents(__DIR__ . '/../messages/de.json'), true);
        self::assertSame('Zu viele Aktionen. Bitte später erneut versuchen.', $texts['integration.woltlab-thread.refused.limit']);
        self::assertSame('Du darfst in diesem Forum keine Themen erstellen.', $texts['integration.woltlab-thread.refused.permission']);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidBoards(): iterable
    {
        yield '0' => [0];
        yield 'text' => ['x'];
        yield 'negative' => [-3];
    }

    #[Group('X-WT-10.AC04.TC01')]
    #[DataProvider('invalidBoards')]
    public function testXWT10AC04TC01AnInvalidBoardForEntriesIsAConfigurationError(mixed $board): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/^advisoryBoard/');

        ForumSettings::from(Decoded::of(['advisoryBoard' => $board] + self::SETTINGS));
    }

    #[Group('X-WT-10.AC05.TC01')]
    public function testXWT10AC05TC01AnExistingThreadOfAnEntryIsDoneWithItsLink(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"' . self::THREAD . '"}');

        $state = $this->thread()->state('advisory-thread', $this->entry());

        self::assertSame([ActionState::DONE, self::THREAD, 'integration.woltlab-thread.open'], [$state->state, $state->resultLink, $state->linkText?->key]);
    }

    // X-WT-11: title

    #[Group('X-WT-11.AC01.TC01')]
    public function testXWT11AC01TC01TheTitleIsTheTitleOfTheEntry(): void
    {
        self::assertSame('Google Chrome: Mehrere Schwachstellen', (new ThreadWriter())->draft($this->entry())->title);
    }

    #[Group('X-WT-11.AC02.TC01')]
    public function testXWT11AC02TC01ATitleOf300CharactersIsCutTo255WithAnEllipsis(): void
    {
        self::assertSame(str_repeat('Ä', 254) . '…', (new ThreadWriter())->draft($this->entry(['title' => str_repeat('Ä', 300)]))->title);
    }

    #[Group('X-WT-11.AC02.TC02')]
    public function testXWT11AC02TC02ATitleOf255CharactersStays(): void
    {
        self::assertSame(str_repeat('Ä', 255), (new ThreadWriter())->draft($this->entry(['title' => str_repeat('Ä', 255)]))->title);
    }

    // X-WT-12: first post

    #[Group('X-WT-12.AC01.TC01')]
    public function testXWT12AC01TC01TheFirstPostInTheOrderOfTheRequirement(): void
    {
        $draft = (new ThreadWriter())->draft($this->entry());

        self::assertSame([
            'Warnstufe Schwer · Browser',
            'Veröffentlicht: 18.12., 09:15',
            'Google hat mehrere Schwachstellen in Chrome behoben.',
            'Quelle: BSI / Bürger-CERT',
            'In CommonSight ansehen',
        ], $draft->lines());
        $links = array_values(array_filter(array_map(static fn($p): ?string => $p->href, $draft->paragraphs)));
        self::assertSame([self::E1_LINK, 'https://lagezentrum.example/?country=DE&view=itsecurity'], $links);
    }

    /** @return iterable<string, array{int, string, string}> */
    public static function levelsAndCategories(): iterable
    {
        yield 'rank 1, mobile' => [1, 'mobile', 'Warnstufe Gering · Smartphone & Tablet'];
        yield 'rank 2, payment' => [2, 'payment', 'Warnstufe Mäßig · Online-Banking & Bezahlen'];
        yield 'rank 4, accounts' => [4, 'accounts', 'Warnstufe Extrem · Konten & Online-Dienste'];
    }

    #[Group('X-WT-12.AC01.TC02')]
    #[DataProvider('levelsAndCategories')]
    public function testXWT12AC01TC02LevelAndCategoryInTheWordingOfTheCard(int $rank, string $category, string $line): void
    {
        $draft = (new ThreadWriter())->draft($this->entry(['level' => ['rank' => $rank, 'label' => 'x'], 'category' => $category]));

        self::assertSame($line, $draft->lines()[0]);
    }

    #[Group('X-WT-12.AC01.TC03')]
    public function testXWT12AC01TC03TimeAndLinkOfAnotherCountry(): void
    {
        $draft = (new ThreadWriter())->draft($this->entry(['time' => '2026-07-01T22:30:00Z'], Scope::CH));

        self::assertSame('Veröffentlicht: 02.07., 00:30', $draft->lines()[1]);
        self::assertSame('https://lagezentrum.example/?country=CH&view=itsecurity', $draft->paragraphs[count($draft->paragraphs) - 1]->href);
    }

    #[Group('X-WT-12.AC02.TC01')]
    public function testXWT12AC02TC01WithoutLevelThePostStartsWithTheCategory(): void
    {
        $draft = (new ThreadWriter())->draft($this->entry(['level' => null]));

        self::assertSame([
            'Browser',
            'Veröffentlicht: 18.12., 09:15',
            'Google hat mehrere Schwachstellen in Chrome behoben.',
            'Quelle: BSI / Bürger-CERT',
            'In CommonSight ansehen',
        ], $draft->lines());
    }

    #[Group('X-WT-12.AC03.TC01')]
    public function testXWT12AC03TC01WithoutShortTextTheSourceFollowsTheDate(): void
    {
        $draft = (new ThreadWriter())->draft($this->entry(['summary' => null]));

        self::assertSame(['Warnstufe Schwer · Browser', 'Veröffentlicht: 18.12., 09:15', 'Quelle: BSI / Bürger-CERT', 'In CommonSight ansehen'], $draft->lines());
    }

    #[Group('X-WT-12.AC04.TC01')]
    public function testXWT12AC04TC01PostsExactlyWhatThePreviewShows(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"' . self::THREAD . '"}');
        $thread = $this->thread();

        $preview = $thread->preview('advisory-thread', $this->entry());
        $thread->run('advisory-thread', $this->entry());

        $call = $this->call(0);
        self::assertSame($preview->title, $call['title']);
        self::assertSame($preview->lines, array_map(static fn(array $p): string => $p['text'] . ($p['link']['text'] ?? ''), $call['paragraphs']));
        self::assertCount(1, $this->http->requests, 'the preview asks the forum nothing');
    }

    // X-WT-13: several states in one call

    #[Group('X-WT-13.AC01.TC01')]
    public function testXWT13AC01TC01TheStatesOfSeveralEntriesAreAskedInOneCall(): void
    {
        $this->http->respond(self::ENDPOINT, json_encode(['states' => [self::KEY1 => ['state' => 'done', 'link' => self::THREAD], self::KEY2 => ['state' => 'available']]], JSON_THROW_ON_ERROR));

        $states = $this->thread()->states('advisory-thread', [$this->entry(), $this->entry(['id' => self::E2])]);

        self::assertCount(1, $this->http->requests);
        self::assertSame(['board' => 70, 'op' => 'states', 'session' => self::SESSION, 'keys' => [self::KEY1, self::KEY2]], $this->call(0));
        self::assertSame([ActionState::DONE, self::THREAD, 'integration.woltlab-thread.open'], [$states[0]->state, $states[0]->resultLink, $states[0]->linkText?->key]);
        self::assertSame(ActionState::AVAILABLE, $states[1]->state);
    }

    #[Group('X-WT-13.AC01.TC02')]
    public function testXWT13AC01TC02TheStatesOfWarningsAreAskedForTheirBoard(): void
    {
        $keys = ['AT|warnings|geosphere:w1', 'AT|warnings|geosphere:w2'];
        $this->http->respond(self::ENDPOINT, json_encode(['states' => array_fill_keys($keys, ['state' => 'available'])], JSON_THROW_ON_ERROR));

        $states = $this->thread()->states('thread', [$this->warning('geosphere:w1'), $this->warning('geosphere:w2')]);

        self::assertCount(1, $this->http->requests);
        self::assertSame(['board' => 69, 'op' => 'states', 'session' => self::SESSION, 'keys' => $keys], $this->call(0));
        self::assertSame([ActionState::AVAILABLE, ActionState::AVAILABLE], [$states[0]->state, $states[1]->state]);
    }

    #[Group('X-WT-13.AC01.TC03')]
    public function testXWT13AC01TC03AnEntryTheForumDoesNotAnswerIsUnavailable(): void
    {
        $this->http->respond(self::ENDPOINT, json_encode(['states' => [self::KEY1 => ['state' => 'available']]], JSON_THROW_ON_ERROR));

        $states = $this->thread()->states('advisory-thread', [$this->entry(), $this->entry(['id' => self::E2])]);

        self::assertSame([ActionState::AVAILABLE, ActionState::UNAVAILABLE], [$states[0]->state, $states[1]->state]);
    }

    /** @return iterable<string, array{string|FailureKind}> */
    public static function failures(): iterable
    {
        yield 'no answer within the time limit' => [FailureKind::Timeout];
        yield 'signature refused (401)' => [FailureKind::ClientError];
        yield 'not JSON' => ['<html>Wartungsarbeiten</html>'];
    }

    #[Group('X-WT-13.AC01.TC04')]
    #[DataProvider('failures')]
    public function testXWT13AC01TC04AFailingForumFailsTheWholeCall(string|FailureKind $answer): void
    {
        $this->http->respond(self::ENDPOINT, $answer);

        $this->expectException(ActionFailure::class);

        $this->thread()->states('advisory-thread', [$this->entry(), $this->entry(['id' => self::E2])]);
    }

    #[Group('X-WT-13.AC02.TC01')]
    public function testXWT13AC02TC01WithoutASessionCookieTheForumIsStillAskedOnce(): void
    {
        $this->http->respond(self::ENDPOINT, json_encode(['states' => [self::KEY1 => ['state' => 'done', 'link' => self::THREAD], self::KEY2 => ['state' => 'unavailable', 'reason' => 'session']]], JSON_THROW_ON_ERROR));

        $states = $this->thread()->states('advisory-thread', [$this->entry(cookies: ['other' => 'x']), $this->entry(['id' => self::E2], cookies: ['other' => 'x'])]);

        self::assertCount(1, $this->http->requests);
        self::assertSame('', $this->call(0)['session']);
        self::assertSame([ActionState::DONE, self::THREAD], [$states[0]->state, $states[0]->resultLink]);
        self::assertSame(ActionState::UNAVAILABLE, $states[1]->state);
    }

    // helpers

    private function thread(): WoltlabThread
    {
        $settings = ForumSettings::from(Decoded::of(self::SETTINGS));

        return new WoltlabThread(new ForumClient($this->http, $settings, static fn(): int => 1790000000), $settings);
    }

    /** @return array<string, mixed> the body of the n-th call to the forum */
    private function call(int $index): array
    {
        return json_decode((string) $this->http->requests[$index]->body?->content, true);
    }

    /**
     * E1 of the catalogue, with changes; a value null removes the field.
     *
     * @param array<string, mixed> $change
     * @param array<string, string>|null $cookies
     */
    private function entry(array $change = [], Scope $scope = Scope::DE, ?array $cookies = null): ActionSubject
    {
        $item = array_filter($change + [
            'kind' => 'advisory',
            'id' => self::E1,
            'title' => 'Google Chrome: Mehrere Schwachstellen',
            'url' => self::E1_LINK,
            'source' => 'BSI / Bürger-CERT',
            'time' => '2026-12-18T08:15:00Z',
            'regionIds' => [],
            'summary' => 'Google hat mehrere Schwachstellen in Chrome behoben.',
            'level' => ['rank' => 3, 'label' => 'Kritikalität 3'],
            'category' => 'browser',
        ], static fn(mixed $value): bool => $value !== null);

        return new ActionSubject(LayerId::from('itsecurity'), $scope, Decoded::of($item), $cookies ?? ['wsc_user_session' => self::SESSION], 'https://lagezentrum.example/');
    }

    private function warning(string $id): ActionSubject
    {
        return new ActionSubject(LayerId::from('warnings'), Scope::AT, Decoded::of([
            'kind' => 'warning',
            'id' => $id,
            'title' => 'Gewitterwarnung · Orange',
            'url' => 'https://warnungen.zamg.at/',
            'regionIds' => ['AT-9'],
            'hazard' => ['key' => 'hazard.thunderstorm'],
            'severity' => 'Severe',
            'awareness' => 'orange',
            'area' => 'Wien',
        ]), ['wsc_user_session' => self::SESSION], 'https://lagezentrum.example/');
    }
}
