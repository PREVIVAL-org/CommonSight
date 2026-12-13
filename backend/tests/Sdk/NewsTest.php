<?php

declare(strict_types=1);

namespace CommonSight\Tests\Sdk;

use CommonSight\Infrastructure\Xml\SafeXmlReader;
use CommonSight\Model\Item\CatalogTerm;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\News\FeedEntry;
use CommonSight\Sdk\News\NewsFeed;
use CommonSight\Sdk\News\NewsFeedParser;
use CommonSight\Sdk\News\NewsMapper;
use CommonSight\Sdk\News\NewsTopicClassifier;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Text\SafeUrl;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Sdk\Text\UtcTimeParser;
use CommonSight\Tests\Support\Fixtures;
use CommonSight\Tests\Support\SnapshotContract;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** Q-NE-04, Q-NE-07, F-09: topic precedence, keyword matches and safe reading of the news feeds. */
final class NewsTest extends TestCase
{
    private ParseContext $context;

    protected function setUp(): void
    {
        $this->context = new ParseContext(Scope::AT, UtcInstant::fromIso('2026-09-28T12:00:00Z'));
    }

    /** Q-NE-04: the order of the checks is the precedence. */
    public function testNewsTopicsInPriorityOrder(): void
    {
        $classifier = new NewsTopicClassifier();

        self::assertEquals(new CatalogTerm('infrastructure'), $classifier->classify('Stromausfall nach Sturm'));
        self::assertEquals(new CatalogTerm('weather'), $classifier->classify('Hochwasser im Süden, Angriff abgewehrt'));
        self::assertEquals(new CatalogTerm('conflict'), $classifier->classify('Raketenangriff auf Kiew'));
        self::assertNull($classifier->classify('Bundesliga: Bayern gewinnt'));
        self::assertEquals(new CatalogTerm('conflict'), $classifier->classify('Nato-Gipfel in Den Haag'));
        self::assertEquals(new CatalogTerm('conflict'), $classifier->classify('Iranische Drohnen über dem Golf'));
        self::assertNull($classifier->classify('Senator besucht Tirana'), 'names hidden in other words');
        self::assertNull($classifier->classify('Sturm Graz gewinnt das Derby'), 'a football club');
        self::assertEquals(new CatalogTerm('weather'), $classifier->classify('Sturmtief zieht über Graz'));
        self::assertNull($classifier->classify('Ansturm auf Konzerttickets'), 'a rush is no storm');
        self::assertNull($classifier->classify('Regierung will Inflation in den Griff kriegen'), 'kriegen (to get) is no war');
        self::assertNull($classifier->classify('Kostenexplosion bei Mieten'), 'rising costs are no blast');
        self::assertNull($classifier->classify('Tarifkonflikt bei der Bahn'), 'a pay dispute is no armed conflict');
        self::assertEquals(new CatalogTerm('infrastructure'), $classifier->classify('Gasexplosion in Wohnhaus'));
        self::assertEquals(new CatalogTerm('conflict'), $classifier->classify('Bürgerkrieg im Sudan'));
        self::assertEquals(new CatalogTerm('conflict'), $classifier->classify('Kriegsgefahr wächst'));
    }

    /**
     * Derived from doc/testcases/Q-NE-07.testcases.md (version 1); the key is the test case id.
     *
     * @return iterable<string, array{string, string, string, list<array{word: string, in: string}>}>
     */
    public static function keywordMatches(): iterable
    {
        $t = static fn(string $word): array => ['word' => $word, 'in' => 'title'];
        $d = static fn(string $word): array => ['word' => $word, 'in' => 'description'];
        $five = 'Krieg: Russland greift Ukraine mit Drohnen und Raketen an';
        $fiveMatches = [$t('Krieg'), $t('Russland'), $t('Ukraine'), $t('Drohnen'), $t('Raketen')];

        yield 'Q-NE-07.AC01.TC01' => ['SpaceX fängt Riesen-Rakete Starship erstmals wieder auf', '', 'conflict', [$t('Riesen-Rakete')]];
        yield 'Q-NE-07.AC01.TC02' => ['Rakete startet in Florida', '', 'conflict', [$t('Rakete')]];
        yield 'Q-NE-07.AC01.TC03' => ['Raketen- und Drohnenabwehr verstärkt', '', 'conflict', [$t('Raketen'), $t('Drohnenabwehr')]];
        yield 'Q-NE-07.AC02.TC01' => ['Bahn zieht positive Bilanz zu Alkoholverbot an Bahnhöfen', 'Weniger Angriffe auf Personal', 'conflict', [$d('Angriffe')]];
        yield 'Q-NE-07.AC03.TC01' => ['Drohnenangriff auf Kiew', '', 'conflict', [$t('Drohnenangriff')]];
        yield 'Q-NE-07.AC04.TC01' => ['Hochwasser im Süden, Angriff abgewehrt', '', 'weather', [$t('Hochwasser')]];
        yield 'Q-NE-07.AC04.TC02' => ['Stromausfall nach Raketenangriff', '', 'infrastructure', [$t('Stromausfall')]];
        yield 'Q-NE-07.AC05.TC01' => ['Angriff auf Kiew', 'Der ANGRIFF dauerte die ganze Nacht', 'conflict', [$t('Angriff')]];
        yield 'Q-NE-07.AC05.TC02' => ['Krieg, Krieg und kein Ende', '', 'conflict', [$t('Krieg')]];
        yield 'Q-NE-07.AC06.TC01' => [$five, '', 'conflict', $fiveMatches];
        yield 'Q-NE-07.AC06.TC02' => [$five, 'NATO berät über die Lage', 'conflict', $fiveMatches];
        yield 'Q-NE-07.AC07.TC01' => ['Tarifkonflikt bei der Bahn, Angriff auf Schaffner', '', 'conflict', [$t('Angriff')]];
        yield 'Q-NE-07.AC07.TC02' => ['Kostenexplosion nach Hackerangriff', '', 'infrastructure', [$t('Hackerangriff')]];
        yield 'Q-NE-07.AC07.TC03' => ['Sturm Graz: Fans nach Angriff verurteilt', '', 'conflict', [$t('Angriff')]];
    }

    /**
     * Q-NE-07: the item names the words that led to its category.
     *
     * @param list<array{word: string, in: string}> $matches
     */
    #[DataProvider('keywordMatches')]
    #[Group('Q-NE-07')]
    public function testNewsItemNamesTheWordsOfItsCategory(string $title, string $description, string $category, array $matches): void
    {
        $mapper = new NewsMapper(new NewsTopicClassifier(), new SafeUrl(), new NewsFeed('news-orf', 'orf', 'ORF.at', 'https://rss.orf.at/news.xml'));

        $item = $mapper->map(new FeedEntry('1', $title, $description, 'https://orf.at/stories/1/', null), $this->context);

        self::assertNotNull($item);
        $json = $item->jsonSerialize();
        self::assertSame($category, $json['category']);
        self::assertSame($matches, $json['matches']);
    }

    /** @return iterable<string, array{mixed, bool}> */
    public static function matchesInTheContract(): iterable
    {
        yield 'Q-NE-07.AC08.TC01' => [null, false];
        yield 'Q-NE-07.AC08.TC02' => [[], false];
        yield 'Q-NE-07.AC08.TC03' => [[['word' => 'Angriff', 'in' => 'title']], true];
    }

    /** Q-NE-07.AC08: a news item without matches does not satisfy the contract. */
    #[DataProvider('matchesInTheContract')]
    #[Group('Q-NE-07')]
    public function testTheContractRequiresMatches(mixed $matches, bool $valid): void
    {
        $snapshot = Fixtures::contractJson('fixtures/news-global.json');
        $snapshot['stats'] = (object) $snapshot['stats'];
        $snapshot['items'] = [$snapshot['items'][0]];
        unset($snapshot['items'][0]['matches']);
        if ($matches !== null) {
            $snapshot['items'][0]['matches'] = $matches;
        }

        $violations = SnapshotContract::violations((string) json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), 'snapshot.schema.json');

        $valid ? self::assertNull($violations) : self::assertNotNull($violations);
    }

    /** F-09: XML with a DTD is not processed. */
    public function testFeedWithDoctypeIsRejected(): void
    {
        $this->expectException(UnreadableResponse::class);

        (new NewsFeedParser(new SafeXmlReader(), new UtcTimeParser(), new TextCleaner()))->parse(
            Fixtures::body('<?xml version="1.0"?><!DOCTYPE rss [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss><channel><item><title>&x;</title></item></channel></rss>'),
            $this->context,
        );
    }
}
