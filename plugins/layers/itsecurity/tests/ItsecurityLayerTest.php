<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer\Tests;

use CommonSight\Application\RunOutcome;
use CommonSight\Model\FeedStatus;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Item\AdvisoryItem;
use CommonSight\Model\Snapshot;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\FakeClock;
use CommonSight\Tests\Support\FakeHttpClient;
use CommonSight\Tests\Support\LayerHarness;
use CommonSight\Tests\Support\RefreshChain;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Q-IT-*: the layer itsecurity on its five sources, each fetched for every country (Q-IT-18), with the test cases of doc/testcases/Q-IT.testcases.md; the
 * snapshots of the recordings become the examples of the frontend tests (contract/fixtures).
 */
final class ItsecurityLayerTest extends TestCase
{
    private const NOW = '2026-12-20T10:00:00Z';
    /** Shortly after the recordings of the sources (tests/responses of each source plugin). */
    private const RECORDED_NOW = '2026-12-20T12:00:00Z';

    private const CSW_FEED = 'https://www.bsi.bund.de/SiteGlobals/Functions/RSSFeed/RSSNewsfeed/RSSNewsfeed_CSW.xml';
    private const BUERGERCERT_FEED = 'https://wid.cert-bund.de/content/public/buergercert/rss';
    private const CERT_AT_FEED = 'https://www.cert.at/cert-at.de.warnings.rss_2.0.xml';
    private const BACS_PAGE = 'https://www.bacs.admin.ch/de/aktuelle-vorfaelle';
    /** The pages of the CERT-Bund interface, followed by the number of the page. */
    private const CERT_BUND = 'https://wid.cert-bund.de/content/public/securityAdvisory?size=1000&sort=published%2Cdesc&page=';
    /** The pages of the BSI warnings, one per warning. */
    private const CSW_PAGES = 'https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/';

    private const CSW1_LINK = 'https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html';
    private const CSW1_TITLE = 'Version 1.0: Google Chrome - Neue Schwachstelle wird aktiv ausgenutzt';
    private const BC1_LINK = 'https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=ebc4a292-5318-41ee-b336-31c5a5bb0e68';
    private const BC1_TEXT = 'Ein Angreifer mit gültigen Zugangsdaten kann über das Netzwerk mehrere Schwachstellen in DrayTek Vigor ausnutzen, um schädliche Befehle auf dem Router auszuführen.';
    private const BC2_LINK = 'https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=566a1606-6fa0-42d7-b446-bf8952c7de3b';
    private const CA1_LINK = 'https://www.cert.at/de/warnungen/2026/12/weitere-kritische-sicherheitslucke-in-microsoft-internet-information-services-iis-aktiv-ausgenutzt-updates-verfugbar';
    private const CA1_TITLE = 'Kritische Sicherheitslücke in Google Chrome - aktiv ausgenutzt - Updates verfügbar';
    private const BA1_TITLE = 'Warnung: E-Vignette Phishing E-Mails';
    private const CB1_TITLE = 'Apple iOS: Mehrere Schwachstellen';
    private const CB1_PUBLISHED = '2026-12-18T12:20:47.231Z';
    /** The CSAF documents of the CERT-Bund advisories. */
    private const CSAF = 'https://wid.cert-bund.de/.well-known/csaf/white/';
    private const CB1_DOCUMENT = self::CSAF . '2026/wid-sec-w-2026-5413.json';
    private const CB1_SUMMARY = 'Ein entfernter, anonymer Angreifer kann mehrere Schwachstellen in Apple iOS ausnutzen, um beliebigen Programmcode auszuführen.';
    private const BA1_TEXT = 'Die kritische Schwachstelle «Java4Shell» (CVE-2026-114938) ermöglicht Angreifern, über das Netzwerk Schadcode auf betroffenen Systemen auszuführen.';

    /** @return iterable<string, array{Scope}> */
    public static function scopes(): iterable
    {
        yield 'DE' => [Scope::DE];
        yield 'AT' => [Scope::AT];
        yield 'CH' => [Scope::CH];
    }

    /** The recordings of the sources give valid snapshots of advisories only. */
    #[DataProvider('scopes')]
    public function testRecordingsGiveValidSnapshots(Scope $scope): void
    {
        $snapshot = (new LayerHarness())->record(LayerId::from('itsecurity'), $scope, self::RECORDED_NOW);

        self::assertContainsOnlyInstancesOf(AdvisoryItem::class, $snapshot->items);
        foreach ($snapshot->items as $item) {
            self::assertSame([], $item->common()->regionIds, 'Q-IT-02: no location');
            self::assertNull($item->common()->position);
            self::assertNotNull($item->category, 'Q-IT-02: every delivered advisory has a category');
        }
    }

    #[Group('Q-IT-03.AC01.TC01')]
    public function testBsiWarningBecomesAnAdvisoryWithoutSummary(): void
    {
        $snapshot = $this->germany(self::rss(self::csw1()), self::rss());

        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame('advisory', $item->jsonSerialize()['kind']);
        self::assertSame(
            [self::CSW1_LINK, self::CSW1_LINK, self::CSW1_TITLE, '2026-12-11T11:25:00Z', 'BSI'],
            [$item->common->id, $item->common->url, $item->common->title, $item->common->time?->toIso(), $item->common->source],
        );
        self::assertNull($item->summary);
        self::assertNull($item->reference);
    }

    #[Group('Q-IT-03.AC01.TC02')]
    public function testBsiWarningInSummerTimeKeepsTheOffsetOfTheFeed(): void
    {
        $entry = self::cswEntry('https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2025/2025-270001-1032.html', 'Version 1.0: Google Chrome im Sommer', 'Wed, 27 Aug 2025 12:15:00 +0200');
        $snapshot = $this->germany(self::rss($entry), self::rss(), '2025-09-01T10:00:00Z');

        self::assertSame('2025-08-27T10:15:00Z', self::advisory($snapshot, 0)->common->time?->toIso());
    }

    #[Group('Q-IT-04.AC01.TC01')]
    public function testBuergerCertWarningCarriesShortTextAndNumber(): void
    {
        $snapshot = $this->germany(self::rss(), self::rss(self::bc1()));

        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame(
            ['WID-TW-2026-0413', 'WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen', self::BC1_LINK, self::BC1_TEXT, '2026-12-18T12:40:46Z', 'BSI Bürger-CERT'],
            [$item->common->id, $item->reference, $item->common->title, $item->common->url, $item->summary, $item->common->time?->toIso(), $item->common->source],
        );
    }

    #[Group('Q-IT-02.AC01.TC01')]
    public function testSummaryIsPlainText(): void
    {
        $entry = self::bcEntry('WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen', self::BC1_LINK, 'Mehrere &lt;b&gt;Schwachstellen&lt;/b&gt; in  Chrome &amp; Edge', 'Fri, 18 Dec 2026 12:40:46 GMT');
        $snapshot = $this->germany(self::rss(), self::rss($entry));

        self::assertSame('Mehrere Schwachstellen in Chrome & Edge', self::advisory($snapshot, 0)->summary);
    }

    #[Group('Q-IT-05.AC01.TC01')]
    public function testCertAtWarningComesWithoutItsText(): void
    {
        $snapshot = $this->austria(self::rss(self::ca1()));

        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame(
            [self::CA1_LINK, self::CA1_LINK, self::CA1_TITLE, '2026-12-10T22:01:17Z', 'CERT.at'],
            [$item->common->id, $item->common->url, $item->common->title, $item->common->time?->toIso(), $item->common->source],
        );
        self::assertNull($item->summary);
        self::assertNull($item->reference);
    }

    #[Group('Q-IT-06.AC01.TC01')]
    public function testBacsEntryInWinterTime(): void
    {
        $snapshot = $this->switzerland(self::bacsPage(self::ba1()), '2026-12-01T10:00:00Z');

        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame(
            [self::BA1_TITLE, 'https://www.bacs.admin.ch/de/warnung-java-2-de', 'https://www.bacs.admin.ch/de/warnung-java-2-de', '2026-11-17T23:00:00Z', 'BACS'],
            [$item->common->title, $item->common->url, $item->common->id, $item->common->time?->toIso(), $item->common->source],
        );
        self::assertNull($item->summary);
    }

    #[Group('Q-IT-06.AC01.TC02')]
    public function testBacsEntryInSummerTime(): void
    {
        $card = self::bacsCard('31. Juli 2026', 'Phishing im Namen der Steuerverwaltung', '/de/phishing-steuerverwaltung', 'Kurztext.');
        $snapshot = $this->switzerland(self::bacsPage($card), '2026-08-05T10:00:00Z');

        self::assertSame('2026-07-30T22:00:00Z', self::advisory($snapshot, 0)->common->time?->toIso());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function ages(): iterable
    {
        yield 'Q-IT-07.AC01.TC01 just inside' => ['Fri, 20 Nov 2026 10:00:01 GMT', true];
        yield 'Q-IT-07.AC01.TC02 just outside' => ['Fri, 20 Nov 2026 09:59:59 GMT', false];
        yield 'Q-IT-07.AC03.TC01 on the boundary' => ['Fri, 20 Nov 2026 10:00:00 GMT', true];
    }

    #[Group('Q-IT-07.AC01.TC01')]
    #[Group('Q-IT-07.AC01.TC02')]
    #[Group('Q-IT-07.AC03.TC01')]
    #[DataProvider('ages')]
    public function testOnlyAdvisoriesOfTheLastThirtyDays(string $pubDate, bool $delivered): void
    {
        $entry = self::bcEntry('WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen', self::BC1_LINK, self::BC1_TEXT, $pubDate);
        $snapshot = $this->germany(self::rss(), self::rss($entry));

        self::assertSame($delivered ? ['WID-TW-2026-0413'] : [], self::ids($snapshot));
    }

    #[Group('Q-IT-07.AC02.TC01')]
    public function testNewestFirstWithinASource(): void
    {
        $feed = self::rss(
            self::bcEntry('WID-TW-2026-0413', 'Chrome A', self::BC1_LINK, 'a', 'Fri, 18 Dec 2026 12:40:46 GMT'),
            self::bcEntry('WID-TW-2026-0409', 'Chrome B', self::BC1_LINK . '9', 'b', 'Fri, 11 Dec 2026 09:00:00 GMT'),
            self::bcEntry('WID-TW-2026-0412', 'Chrome C', self::BC2_LINK, 'c', 'Mon, 14 Dec 2026 11:05:00 GMT'),
        );
        $snapshot = $this->germany(self::rss(), $feed);

        self::assertSame(['WID-TW-2026-0413', 'WID-TW-2026-0412', 'WID-TW-2026-0409'], self::ids($snapshot));
    }

    #[Group('Q-IT-07.AC02.TC02')]
    public function testNewestFirstAcrossTheSourcesOfGermany(): void
    {
        $snapshot = $this->germany(self::rss(self::csw1()), self::rss(self::bc1(), self::bc2()));

        self::assertSame(['WID-TW-2026-0413', 'WID-TW-2026-0412', self::CSW1_LINK], self::ids($snapshot));
    }

    #[Group('Q-IT-08.AC01.TC01')]
    public function testGermanyIsPartialWhenTheBuergerCertFails(): void
    {
        $snapshot = $this->germany(self::rss(self::csw1()), FailureKind::ServerError);

        self::assertSame(FeedStatus::Partial, $snapshot->status);
        self::assertSame([self::CSW1_LINK], self::ids($snapshot));
    }

    #[Group('Q-IT-08.AC01.TC02')]
    public function testGermanyIsPartialWhenTheBsiWarningsFail(): void
    {
        $snapshot = $this->germany(FailureKind::ServerError, self::rss(self::bc1()));

        self::assertSame(FeedStatus::Partial, $snapshot->status);
        self::assertSame(['WID-TW-2026-0413'], self::ids($snapshot));
    }

    #[Group('Q-IT-08.AC01.TC03')]
    public function testABodyThatIsNoFeedIsAFailedSource(): void
    {
        $errorPage = '<!DOCTYPE html><html><head><title>503 Service Unavailable</title></head><body><h1>Service Unavailable</h1><br></body></html>';
        $snapshot = $this->germany(self::rss(self::csw1()), $errorPage);

        self::assertSame(FeedStatus::Partial, $snapshot->status);
        self::assertSame([self::CSW1_LINK], self::ids($snapshot));
    }

    #[Group('Q-IT-08.AC05.TC01')]
    public function testBacsPageWithoutAReadableEntryLeavesSwitzerlandPartialWithItsLastEntries(): void
    {
        $http = new FakeHttpClient();
        self::quiet($http);
        $http->respond(self::BACS_PAGE, self::bacsPage(self::ba1()));
        $chain = new RefreshChain($http, new CollectingLogger(), new FakeClock(UtcInstant::fromIso('2026-12-01T10:00:00Z')));
        $good = $this->lane($chain, '2026-12-01T10:00:00Z');
        self::assertSame(RunOutcome::Updated, $good['CH-itsecurity'] ?? null);
        self::assertSame([FeedStatus::Ok, 1], [$chain->states->read(LayerId::from('itsecurity'), Scope::CH)?->status, $chain->states->read(LayerId::from('itsecurity'), Scope::CH)?->itemCount]);

        // The frame of the page as before, the entries in a markup the source does not know.
        $http->respond(self::BACS_PAGE, self::bacsPage('<article class="teaser"><h4>' . self::BA1_TITLE . '</h4></article>'));
        $broken = $this->lane($chain, '2026-12-01T10:30:00Z');

        self::assertNotSame(RunOutcome::Failed, $broken['CH-itsecurity'] ?? null, 'the other sources were read');
        $state = $chain->states->read(LayerId::from('itsecurity'), Scope::CH);
        self::assertSame([FeedStatus::Partial, 1], [$state?->status, $state?->itemCount], 'the last good entries of the BACS stay');
        self::assertNotNull($state?->file);
        self::assertStringContainsString('https://www.bacs.admin.ch/de/warnung-java-2-de', (string) $chain->snapshots->read((string) $state?->file));
    }

    #[Group('Q-IT-08.AC06.TC01')]
    public function testAustriaIsPartialWithTheOtherAuthoritiesWhenCertAtFails(): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::CERT_AT_FEED, FailureKind::ServerError);
        $harness->http->respond(self::BUERGERCERT_FEED, self::rss(self::bc2()));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::AT, self::NOW);

        self::assertSame(FeedStatus::Partial, $snapshot->status);
        self::assertSame(['WID-TW-2026-0412'], self::ids($snapshot));
    }

    #[Group('Q-IT-08.AC03.TC01')]
    public function testAFeedWithOnlyOldEntriesIsOkAndEmpty(): void
    {
        $old = self::certAtEntry('https://www.cert.at/de/warnungen/2026/11/alt', 'Alte Warnung zu Google Chrome', 'Thu, 05 Nov 2026 10:00:00 GMT');
        $snapshot = $this->austria(self::rss($old));

        self::assertSame(FeedStatus::Ok, $snapshot->status);
        self::assertSame([], $snapshot->items);
    }

    #[Group('Q-IT-08.AC04.TC01')]
    public function testUnusableEntriesAreLeftOutWithoutFailingTheFetch(): void
    {
        $feed = self::rss(
            self::bcEntry('WID-TW-2026-0413', '', self::BC1_LINK, self::BC1_TEXT, 'Fri, 18 Dec 2026 12:40:46 GMT'),
            self::bcEntry('WID-TW-2026-0412', 'Google Chrome: Mehrere Schwachstellen', 'javascript:alert(1)', 'x', 'Mon, 14 Dec 2026 11:05:00 GMT'),
            self::bcEntry('WID-TW-2026-0411', 'GIMP: Schwachstelle ermöglicht Denial of Service', 'https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=0411', 'y', 'Wed, 16 Dec 2026 08:00:00 GMT'),
        );
        $snapshot = $this->germany(self::rss(), $feed);

        self::assertSame(['WID-TW-2026-0411'], self::ids($snapshot));
        self::assertNotSame(FeedStatus::Error, $snapshot->status);
        self::assertNotContains('issue.sourceFailed', array_map(static fn($issue): string => $issue->key, $snapshot->issues));
    }

    /** @return iterable<string, array{int, string}> */
    public static function criticalities(): iterable
    {
        yield 'Q-IT-10.AC06.TC01 normal case' => [2, 'Kritikalität 2'];
        yield 'Q-IT-10.AC07.TC01 lowest' => [1, 'Kritikalität 1'];
        yield 'Q-IT-10.AC07.TC02' => [3, 'Kritikalität 3'];
        yield 'Q-IT-10.AC07.TC03 highest' => [4, 'Kritikalität 4'];
    }

    #[Group('Q-IT-10.AC06.TC01')]
    #[Group('Q-IT-10.AC07.TC01')]
    #[Group('Q-IT-10.AC07.TC02')]
    #[Group('Q-IT-10.AC07.TC03')]
    #[DataProvider('criticalities')]
    public function testBsiWarningTakesItsLevelFromItsPage(int $rank, string $label): void
    {
        $harness = $this->germanyHarness(self::rss(self::csw1()), self::rss());
        $harness->http->respond(self::CSW1_LINK, self::warningPage('<div class="riskLevel">' . "\n    <p>Kritikalität " . $rank . "</p>\n  </div>"));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame([$rank, $label], [$item->level?->rank, $item->level?->label]);
        self::assertSame(
            [self::CSW1_LINK, self::CSW1_LINK, self::CSW1_TITLE, '2026-12-11T11:25:00Z', 'BSI', null, null],
            [$item->common->id, $item->common->url, $item->common->title, $item->common->time?->toIso(), $item->common->source, $item->summary, $item->reference],
        );
    }

    /** @return iterable<string, array{string|FailureKind}> */
    public static function pagesWithoutLevel(): iterable
    {
        yield 'Q-IT-10.AC03.TC01 page fails' => [FailureKind::ServerError];
        yield 'Q-IT-10.AC04.TC01 no level on the page' => [self::warningPage('')];
        yield 'Q-IT-10.AC04.TC02 above the scale' => [self::warningPage('<div class="riskLevel"><p>Kritikalität 7</p></div>')];
        yield 'Q-IT-10.AC04.TC03 below the scale' => [self::warningPage('<div class="riskLevel"><p>Kritikalität 0</p></div>')];
    }

    #[Group('Q-IT-10.AC03.TC01')]
    #[Group('Q-IT-10.AC04.TC01')]
    #[Group('Q-IT-10.AC04.TC02')]
    #[Group('Q-IT-10.AC04.TC03')]
    #[DataProvider('pagesWithoutLevel')]
    public function testBsiWarningWithoutAReadableLevelStaysWithoutOne(string|FailureKind $page): void
    {
        $harness = $this->germanyHarness(self::rss(self::csw1()), self::rss());
        $harness->http->respond(self::CSW1_LINK, $page);
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame([self::CSW1_LINK], self::ids($snapshot));
        self::assertNull(self::advisory($snapshot, 0)->level);
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    #[Group('Q-IT-10.AC05.TC01')]
    public function testOnlyThePagesOfRecentBsiWarningsAreFetched(): void
    {
        $old = self::cswEntry(self::CSW_PAGES . 'DE/2026/2026-300001-1032_bits.html', 'Version 1.0: Alte Warnung zu Google Chrome', 'Thu, 05 Nov 2026 10:00:00 +0100');
        $harness = $this->germanyHarness(self::rss(self::csw1(), $old), self::rss());
        $harness->http->respond(self::CSW_PAGES, self::warningPage('<div class="riskLevel"><p>Kritikalität 2</p></div>'));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame([self::CSW1_LINK], self::requested($harness, self::CSW_PAGES));
        self::assertSame([self::CSW1_LINK], self::ids($snapshot));
    }

    /** Found in review: a page that was read and names no level is remembered, not fetched again in the next run. */
    public function testAWarningPageWithoutALevelIsNotFetchedAgainInTheNextRun(): void
    {
        $http = new FakeHttpClient();
        $http->respond(self::CSW_FEED, self::rss(self::csw1()));
        $http->respond(self::CSW1_LINK, self::warningPage('<h2>Sachverhalt</h2>'));
        $chain = new RefreshChain($http, new CollectingLogger(), new FakeClock(UtcInstant::fromIso('2026-12-20T09:25:00Z')));
        $this->lane($chain, '2026-12-20T09:25:00Z');
        $this->lane($chain, self::NOW);

        $asked = array_count_values(array_map(static fn($request): string => $request->url, $http->requests));
        self::assertSame([6, 1], [$asked[self::CSW_FEED] ?? 0, $asked[self::CSW1_LINK] ?? 0], 'the feed in both runs for each of the three countries, the page once');
    }

    #[Group('Q-IT-11.AC01.TC01')]
    public function testCriticalCertBundAdvisoryBecomesAnAdvisoryWithItsLevel(): void
    {
        $snapshot = $this->germany(self::rss(), self::rss(), certBund: self::certBundPage(self::cb1()));

        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame('advisory', $item->jsonSerialize()['kind']);
        self::assertSame(
            ['WID-SEC-2026-5413', 'WID-SEC-2026-5413', self::CB1_TITLE, 'https://wid.cert-bund.de/portal/wid/securityadvisory?name=WID-SEC-2026-5413', '2026-12-18T12:20:47Z', 'CERT-Bund', 4, 'kritisch', null],
            [$item->common->id, $item->reference, $item->common->title, $item->common->url, $item->common->time?->toIso(), $item->common->source, $item->level?->rank, $item->level?->label, $item->summary],
        );
    }

    #[Group('Q-IT-11.AC02.TC01')]
    public function testCertBundAdvisoriesBelowCriticalAreLeftOut(): void
    {
        $page = self::certBundPage(
            self::cb('WID-SEC-2026-5424', 'Red Hat Ansible Automation Platform: Schwachstelle ermöglicht Umgehen von Sicherheitsvorkehrungen', 'hoch', '2026-12-18T12:50:46.908Z'),
            self::cb('WID-SEC-2026-5423', self::CB1_TITLE, 'mittel', self::CB1_PUBLISHED),
            self::cb('WID-SEC-2026-5422', self::CB1_TITLE, 'niedrig', self::CB1_PUBLISHED),
        );
        $snapshot = $this->germany(self::rss(), self::rss(), certBund: $page);

        self::assertSame([], $snapshot->items);
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function certBundAges(): iterable
    {
        yield 'Q-IT-11.AC03.TC01 on the boundary' => ['2026-12-13T10:00:00.000Z', true];
        yield 'Q-IT-11.AC03.TC02 just outside' => ['2026-12-13T09:59:59.999Z', false];
    }

    #[Group('Q-IT-11.AC03.TC01')]
    #[Group('Q-IT-11.AC03.TC02')]
    #[DataProvider('certBundAges')]
    public function testOnlyCertBundAdvisoriesOfTheLastSevenDays(string $published, bool $delivered): void
    {
        $page = self::certBundPage(self::cb('WID-SEC-2026-5413', self::CB1_TITLE, 'kritisch', $published));
        $snapshot = $this->germany(self::rss(), self::rss(), certBund: $page);

        self::assertSame($delivered ? ['WID-SEC-2026-5413'] : [], self::ids($snapshot));
    }

    #[Group('Q-IT-11.AC04.TC01')]
    public function testASecondCertBundPageIsFetchedWhileTheFirstEndsWithinSevenDays(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::filler('2026-12-15T08:00:00.000Z')));
        $harness->http->respond(self::CERT_BUND . '1', self::certBundPage(
            self::cb('WID-SEC-2026-5001', self::CB1_TITLE, 'kritisch', '2026-12-14T08:00:00.000Z'),
            self::filler('2026-12-12T08:00:00.000Z'),
        ));
        $harness->http->respond(self::CERT_BUND . '2', self::certBundPage(self::cb('WID-SEC-2026-4001', self::CB1_TITLE, 'kritisch', '2026-12-19T08:00:00.000Z')));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame([self::CERT_BUND . '0', self::CERT_BUND . '1'], self::requested($harness, self::CERT_BUND));
        self::assertSame(['WID-SEC-2026-5001'], self::ids($snapshot));
    }

    #[Group('Q-IT-11.AC04.TC02')]
    public function testOneCertBundPageIsEnoughWhenItReachesBackSevenDays(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::cb1(), self::filler('2026-12-12T08:00:00.000Z')));
        $harness->http->respond(self::CERT_BUND . '1', self::certBundPage(self::cb('WID-SEC-2026-4001', self::CB1_TITLE, 'kritisch', '2026-12-19T08:00:00.000Z')));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame([self::CERT_BUND . '0'], self::requested($harness, self::CERT_BUND));
        self::assertSame(['WID-SEC-2026-5413'], self::ids($snapshot));
    }

    #[Group('Q-IT-11.AC05.TC01')]
    public function testAtMostThreeCertBundPagesPerRun(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        foreach ([0 => '5301', 1 => '5302', 2 => '5303', 3 => '5304'] as $number => $advisory) {
            $harness->http->respond(self::CERT_BUND . $number, self::certBundPage(
                self::cb('WID-SEC-2026-' . $advisory, self::CB1_TITLE, 'kritisch', '2026-12-19T09:0' . (3 - $number) . ':00.000Z'),
                self::filler('2026-12-19T08:00:00.000Z'),
            ));
        }
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame([self::CERT_BUND . '0', self::CERT_BUND . '1', self::CERT_BUND . '2'], self::requested($harness, self::CERT_BUND));
        self::assertSame(['WID-SEC-2026-5301', 'WID-SEC-2026-5302', 'WID-SEC-2026-5303'], self::ids($snapshot));
    }

    /** @return iterable<string, array{string|FailureKind}> */
    public static function certBundFailures(): iterable
    {
        yield 'Q-IT-11.AC06.TC01 error' => [FailureKind::ServerError];
        yield 'Q-IT-11.AC06.TC02 not its JSON' => ['<html><body>Wartung</body></html>'];
        yield 'Q-IT-11.AC06.TC03 JSON without the list' => ['{"timestamp":"2026-12-20T10:00:00Z","status":404,"error":"Not Found"}'];
    }

    #[Group('Q-IT-11.AC06.TC01')]
    #[Group('Q-IT-11.AC06.TC02')]
    #[Group('Q-IT-11.AC06.TC03')]
    #[DataProvider('certBundFailures')]
    public function testGermanyIsPartialWhenCertBundFails(string|FailureKind $answer): void
    {
        $harness = $this->germanyHarness(self::rss(self::csw1()), self::rss(self::bc1()));
        $harness->http->respond(self::CSW1_LINK, self::warningPage('<div class="riskLevel"><p>Kritikalität 2</p></div>'));
        $harness->http->respond(self::CERT_BUND . '0', $answer);
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame(FeedStatus::Partial, $snapshot->status);
        self::assertSame(['WID-TW-2026-0413', self::CSW1_LINK], self::ids($snapshot));
    }

    #[Group('Q-IT-11.AC07.TC01')]
    public function testThirtyDaysForTheFeedsAndSevenForCertBund(): void
    {
        $old = self::bcEntry('WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen', self::BC1_LINK, self::BC1_TEXT, 'Wed, 25 Nov 2026 09:00:00 GMT');
        $page = self::certBundPage(self::cb('WID-SEC-2026-5413', self::CB1_TITLE, 'kritisch', '2026-12-12T08:00:00.000Z'));
        $snapshot = $this->germany(self::rss(), self::rss($old), certBund: $page);

        self::assertSame(['WID-TW-2026-0413'], self::ids($snapshot));
    }

    #[Group('Q-IT-11.AC08.TC01')]
    public function testAnAdvisoryOnTwoPagesAppearsOnceWithItsLatestDate(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::cb1(), self::filler('2026-12-17T10:00:00.000Z')));
        $harness->http->respond(self::CERT_BUND . '1', self::certBundPage(
            self::cb('WID-SEC-2026-5413', self::CB1_TITLE, 'kritisch', '2026-12-17T09:00:00.000Z'),
            self::filler('2026-12-12T08:00:00.000Z'),
        ));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame(['WID-SEC-2026-5413'], self::ids($snapshot));
        self::assertSame('2026-12-18T12:20:47Z', self::advisory($snapshot, 0)->common->time?->toIso());
    }

    #[Group('Q-IT-11.AC09.TC01')]
    public function testUnusableCertBundEntriesAreLeftOutWithoutFailingTheFetch(): void
    {
        $withoutName = '{"basescore":98,"classification":"kritisch","published":"' . self::CB1_PUBLISHED . '","status":"NEU","title":"' . self::CB1_TITLE . '"}';
        $page = self::certBundPage(
            $withoutName,
            self::cb('WID-SEC-2026-5410', '', 'kritisch', '2026-12-18T12:15:00.000Z'),
            self::cb('WID-SEC-2026-5411', 'Apple macOS: Mehrere Schwachstellen', 'kritisch', '2026-12-18T12:20:00.000Z'),
        );
        $snapshot = $this->germany(self::rss(), self::rss(), certBund: $page);

        self::assertSame(['WID-SEC-2026-5411'], self::ids($snapshot));
        self::assertNotSame(FeedStatus::Error, $snapshot->status);
        self::assertNotContains('issue.sourceFailed', array_map(static fn($issue): string => $issue->key, $snapshot->issues));
    }

    #[Group('U-38.AC05.TC02')]
    public function testTheLevelDoesNotChangeTheOrder(): void
    {
        $newer = self::bcEntry('WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen', self::BC1_LINK, self::BC1_TEXT, 'Sat, 19 Dec 2026 09:00:00 GMT');
        $snapshot = $this->germany(self::rss(), self::rss($newer), certBund: self::certBundPage(self::cb1()));

        self::assertSame(['WID-TW-2026-0413', 'WID-SEC-2026-5413'], self::ids($snapshot));
        self::assertNull(self::advisory($snapshot, 0)->level);
        self::assertSame(4, self::advisory($snapshot, 1)->level?->rank);
    }

    #[Group('Q-IT-09.AC02.TC01')]
    public function testASourceFetchedTwentyNineMinutesAgoIsNotAsked(): void
    {
        self::assertSame(0, $this->requestsToCertAtAtTen('2026-12-20T09:31:00Z'));
    }

    #[Group('Q-IT-09.AC02.TC02')]
    public function testASourceFetchedThirtyMinutesAgoIsAskedOncePerCountry(): void
    {
        self::assertSame(3, $this->requestsToCertAtAtTen('2026-12-20T09:30:00Z'));
    }

    /** The requests the fetcher sends to CERT.at at 10:00:00Z when the source was fetched before, for every country, at the given time. */
    private function requestsToCertAtAtTen(string $fetchedAt): int
    {
        $http = new FakeHttpClient();
        $http->respond(self::CERT_AT_FEED, self::rss(self::ca1()));
        $chain = new RefreshChain($http, new CollectingLogger(), new FakeClock(UtcInstant::fromIso($fetchedAt)));
        $this->lane($chain, $fetchedAt);
        $before = count($http->requests);
        self::assertSame(3, $before, 'the first run asks once for each country');

        $this->lane($chain, self::NOW);

        return count($http->requests) - $before;
    }

    /**
     * One run of the lane of the sources, as cron starts it.
     *
     * @return array<string, RunOutcome>
     */
    private function lane(RefreshChain $chain, string $now): array
    {
        $chain->clock->now = UtcInstant::fromIso($now);

        return $chain->laneRunner()->run('heavy', UtcInstant::fromIso($now)->plusSeconds(240))->outcomes;
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function titlesAndCategories(): iterable
    {
        yield 'Q-IT-12.AC01.TC01 browser' => ['Google Chrome: Mehrere Schwachstellen', 'browser'];
        yield 'Q-IT-12.AC01.TC02 mobile' => ['Samsung Android: Mehrere Schwachstellen', 'mobile'];
        yield 'Q-IT-12.AC01.TC03 computer, phrase' => ['Microsoft Patchday Dezember 2026', 'computer'];
        yield 'Q-IT-12.AC01.TC04 network' => ['DrayTek Vigor: Mehrere Schwachstellen', 'network'];
        yield 'Q-IT-12.AC01.TC05 apps' => ['LibreOffice: Mehrere Schwachstellen', 'apps'];
        yield 'Q-IT-12.AC02.TC03 smarthome' => ['Samsung Smart-TV: Schwachstelle ermöglicht Codeausführung', 'smarthome'];
        yield 'Q-IT-12.AC03.TC01 order, mobile first' => ['Apple iOS, iPadOS, macOS und Safari: Mehrere Schwachstellen', 'mobile'];
        yield 'Q-IT-12.AC03.TC02 order, browser before apps' => ['Mozilla Firefox, Firefox ESR und Thunderbird: Mehrere Schwachstellen', 'browser'];
        yield 'Q-IT-12.AC04.TC01 case' => ['GOOGLE CHROME: mehrere schwachstellen', 'browser'];
        yield 'Q-IT-12.AC05.TC01 phrase, not its part' => ['Cisco IOS XE: Mehrere Schwachstellen', null];
        yield 'Q-IT-12.AC05.TC02 whole word' => ['Brandbank: Schwachstelle ermöglicht Codeausführung', null];
        yield 'Q-IT-12.AC05.TC03 whole word, second' => ['OfficeScan: Mehrere Schwachstellen', null];
        yield 'Q-IT-13.AC01.TC03 not for private persons' => ['Moodle: Mehrere Schwachstellen', null];
        yield 'Q-IT-12.AC07.TC01 plural' => ['Sicherheitslücke in Smartphones mehrerer Hersteller', 'mobile'];
        yield 'Q-IT-12.AC07.TC02 inflected' => ['Angriffe auf ungeschützte Routern nehmen zu', 'network'];
        yield 'Q-IT-12.AC07.TC03 compound' => ['Neue Phishingwelle im Namen der Post', 'accounts'];
        yield 'Q-IT-12.AC07.TC04 still not inside a word' => ['Datenbankserver: Mehrere Schwachstellen', null];
        yield 'Q-IT-12.AC08.TC01 variant with hyphen' => ['Smart-Home-Zentrale: Schwachstelle ermöglicht Codeausführung', 'smarthome'];
        yield 'Q-IT-12.AC08.TC02 variant with umlaut' => ['Millionen Passwörter im Umlauf', 'accounts'];
        yield 'Q-IT-12.AC08.TC03 variant of a brand' => ['FritzBox: Schwachstelle ermöglicht Umgehen von Sicherheitsvorkehrungen', 'network'];
        yield 'Q-IT-12.AC09.TC01 whole word only, Opera' => ['Operation Endgame: Infrastruktur beschlagnahmt', null];
        yield 'Q-IT-12.AC09.TC02 whole word only, NAS' => ['NASA cFS: Mehrere Schwachstellen', null];
        yield 'Q-IT-12.AC09.TC03 whole word still found' => ['Opera: Mehrere Schwachstellen', 'browser'];
    }

    #[Group('Q-IT-12.AC01.TC01')]
    #[Group('Q-IT-12.AC01.TC02')]
    #[Group('Q-IT-12.AC01.TC03')]
    #[Group('Q-IT-12.AC01.TC04')]
    #[Group('Q-IT-12.AC01.TC05')]
    #[Group('Q-IT-12.AC02.TC03')]
    #[Group('Q-IT-12.AC03.TC01')]
    #[Group('Q-IT-12.AC03.TC02')]
    #[Group('Q-IT-12.AC04.TC01')]
    #[Group('Q-IT-12.AC05.TC01')]
    #[Group('Q-IT-12.AC05.TC02')]
    #[Group('Q-IT-12.AC05.TC03')]
    #[Group('Q-IT-13.AC01.TC03')]
    #[Group('Q-IT-12.AC07.TC01')]
    #[Group('Q-IT-12.AC07.TC02')]
    #[Group('Q-IT-12.AC07.TC03')]
    #[Group('Q-IT-12.AC07.TC04')]
    #[Group('Q-IT-12.AC08.TC01')]
    #[Group('Q-IT-12.AC08.TC02')]
    #[Group('Q-IT-12.AC08.TC03')]
    #[Group('Q-IT-12.AC09.TC01')]
    #[Group('Q-IT-12.AC09.TC02')]
    #[Group('Q-IT-12.AC09.TC03')]
    #[DataProvider('titlesAndCategories')]
    public function testTheTitleDecidesTheCategoryOrThatTheAdvisoryIsLeftOut(string $title, ?string $category): void
    {
        $snapshot = $this->germany(self::rss(), self::rss(self::bcTitled($title)));

        self::assertSame(FeedStatus::Ok, $snapshot->status);
        self::assertSame($category === null ? [] : [$category], self::categories($snapshot));
    }

    /** @return iterable<string, array{string, string}> */
    public static function bacsTitlesAndCategories(): iterable
    {
        yield 'Q-IT-12.AC02.TC01 accounts, keyword after a hyphen' => ['Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf', 'accounts'];
        yield 'Q-IT-12.AC02.TC02 payment' => ['Betrugsversuche im E-Banking nehmen zu', 'payment'];
    }

    #[Group('Q-IT-12.AC02.TC01')]
    #[Group('Q-IT-12.AC02.TC02')]
    #[DataProvider('bacsTitlesAndCategories')]
    public function testBacsEntriesGetTheirCategory(string $title, string $category): void
    {
        $card = self::bacsCard('18. November 2026', $title, '/de/meldung', 'Kurztext.');
        $snapshot = $this->switzerland(self::bacsPage($card), '2026-12-01T10:00:00Z');

        self::assertSame([$category], self::categories($snapshot));
    }

    #[Group('Q-IT-12.AC06.TC01')]
    public function testACategorisedCertBundAdvisoryKeepsItsLevel(): void
    {
        $page = self::certBundPage(self::cb('WID-SEC-2026-5413', 'Apple iOS: Mehrere Schwachstellen', 'kritisch', self::CB1_PUBLISHED));
        $item = self::advisory($this->germany(self::rss(), self::rss(), certBund: $page), 0);

        self::assertSame(['mobile', 4, 'kritisch'], [$item->category?->value, $item->level?->rank, $item->level?->label]);
    }

    #[Group('Q-IT-13.AC01.TC01')]
    public function testACertBundAdvisoryOnCompanySoftwareIsLeftOut(): void
    {
        $page = self::certBundPage(self::cb('WID-SEC-2026-5413', 'ServiceNow AI Platform: Mehrere Schwachstellen', 'kritisch', self::CB1_PUBLISHED));
        $snapshot = $this->germany(self::rss(), self::rss(), certBund: $page);

        self::assertSame([], $snapshot->items);
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    #[Group('Q-IT-13.AC01.TC02')]
    public function testABsiWarningOnCompanySoftwareIsLeftOut(): void
    {
        $entry = self::cswEntry(self::CSW1_LINK, 'Version 1.0: F5 BIG-IP APM - Zero-Day Schwachstelle wird aktiv ausgenutzt', 'Fri, 11 Dec 2026 12:25:00 +0100');
        $snapshot = $this->germany(self::rss($entry), self::rss());

        self::assertSame([], $snapshot->items);
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    #[Group('Q-IT-13.AC01.TC04')]
    public function testOnlyTheAdvisoriesWithACategoryAreDelivered(): void
    {
        $snapshot = $this->germany(self::rss(), self::rss(self::bc2(), self::bcTitled('Moodle: Mehrere Schwachstellen')));

        self::assertSame(['WID-TW-2026-0412'], self::ids($snapshot));
    }

    #[Group('Q-IT-13.AC02.TC01')]
    public function testACountryWithoutAMatchIsEmptyAndOk(): void
    {
        $entry = self::certAtEntry(self::CA1_LINK, 'Kritische Sicherheitslücke in F5 BIG-IP APM - aktiv ausgenutzt - Hotfixes verfügbar', 'Thu, 10 Dec 2026 22:01:17 GMT');
        $snapshot = $this->austria(self::rss($entry));

        self::assertSame([], $snapshot->items);
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    #[Group('Q-IT-14.AC01.TC01')]
    public function testTheOverviewCountsTheDeliveredAdvisories(): void
    {
        $harness = $this->germanyHarness(
            self::rss(self::cswEntry(self::CSW1_LINK, self::CSW1_TITLE, 'Tue, 01 Dec 2026 09:00:00 +0100')),
            self::rss(self::bcTitled('Google Chrome: Mehrere Schwachstellen')),
        );
        $harness->http->respond(self::CSW1_LINK, self::warningPage('<div class="riskLevel"><p>Kritikalität 2</p></div>'));
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::cb('WID-SEC-2026-5413', 'Apple iOS: Mehrere Schwachstellen', 'kritisch', '2026-12-15T08:00:00.000Z')));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame(
            [
                'count' => 3,
                'recent' => 2,
                'highest' => 4,
                'categories' => ['mobile' => 1, 'browser' => 2, 'computer' => 0, 'network' => 0, 'smarthome' => 0, 'payment' => 0, 'accounts' => 0, 'apps' => 0],
                'newest' => '2026-12-18T12:40:46Z',
            ],
            self::overview($snapshot),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function feedsWithoutShownAdvisories(): iterable
    {
        yield 'Q-IT-14.AC02.TC01 no advisories' => [self::rss()];
        yield 'Q-IT-14.AC02.TC02 only advisories that are not shown' => [self::rss(self::certAtEntry(self::CA1_LINK, 'Kritische Sicherheitslücke in F5 BIG-IP APM - aktiv ausgenutzt - Hotfixes verfügbar', 'Thu, 10 Dec 2026 22:01:17 GMT'))];
    }

    #[Group('Q-IT-14.AC02.TC01')]
    #[Group('Q-IT-14.AC02.TC02')]
    #[DataProvider('feedsWithoutShownAdvisories')]
    public function testTheOverviewOfACountryWithoutAdvisoriesIsEmpty(string $feed): void
    {
        self::assertSame(
            [
                'count' => 0,
                'recent' => 0,
                'highest' => null,
                'categories' => ['mobile' => 0, 'browser' => 0, 'computer' => 0, 'network' => 0, 'smarthome' => 0, 'payment' => 0, 'accounts' => 0, 'apps' => 0],
                'newest' => null,
            ],
            self::overview($this->austria($feed)),
        );
    }

    #[Group('Q-IT-14.AC03.TC01')]
    public function testRecentAreTheAdvisoriesOfTheLastSevenDays(): void
    {
        $snapshot = $this->germany(self::rss(), self::rss(
            self::bcEntry('WID-TW-2026-0413', 'Google Chrome: Mehrere Schwachstellen', self::BC1_LINK, self::BC1_TEXT, 'Sun, 13 Dec 2026 10:00:00 GMT'),
            self::bcEntry('WID-TW-2026-0412', 'Google Chrome: Schwachstelle', self::BC2_LINK, self::BC1_TEXT, 'Sun, 13 Dec 2026 09:59:59 GMT'),
        ));

        self::assertSame([2, 1], [self::overview($snapshot)['count'], self::overview($snapshot)['recent']]);
    }

    /** @return iterable<string, array{Scope}> */
    public static function countriesAbroad(): iterable
    {
        yield 'AT' => [Scope::AT];
        yield 'CH' => [Scope::CH];
    }

    #[Group('Q-IT-18.AC01.TC01')]
    #[Group('Q-IT-18.AC01.TC02')]
    #[Group('Q-IT-18.AC01.TC03')]
    #[Group('Q-IT-19.AC02.TC01')]
    #[Group('Q-IT-19.AC02.TC02')]
    #[Group('Q-IT-19.AC02.TC03')]
    #[DataProvider('scopes')]
    public function testAProductAdvisoryOfTheBsiIsDeliveredInEveryCountry(Scope $scope): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::BUERGERCERT_FEED, self::rss(self::bc2()));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), $scope, self::NOW);

        self::assertSame(FeedStatus::Ok, $snapshot->status);
        self::assertCount(1, $snapshot->items);
        $item = self::advisory($snapshot, 0);
        self::assertSame(
            ['WID-TW-2026-0412', 'WID-TW-2026-0412', 'Google Chrome: Mehrere Schwachstellen', self::BC2_LINK, 'BSI Bürger-CERT', 'browser'],
            [$item->common->id, $item->reference, $item->common->title, $item->common->url, $item->common->source, $item->category?->value],
        );
        self::assertNotNull($item->summary);
        self::assertArrayNotHasKey('affectedCountry', $item->jsonSerialize(), 'Q-IT-19: an advisory on a product concerns no single country');
    }

    #[Group('Q-IT-18.AC02.TC01')]
    #[Group('Q-IT-18.AC02.TC02')]
    #[Group('Q-IT-18.AC02.TC03')]
    #[DataProvider('scopes')]
    public function testAProductAdvisoryOfCertAtIsDeliveredInEveryCountry(Scope $scope): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::CERT_AT_FEED, self::rss(self::ca1()));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), $scope, self::NOW);

        self::assertSame([self::CA1_LINK], self::ids($snapshot));
        self::assertSame(['CERT.at', 'browser', null], [self::advisory($snapshot, 0)->common->source, self::advisory($snapshot, 0)->category?->value, self::advisory($snapshot, 0)->summary]);
    }

    #[Group('Q-IT-18.AC02.TC04')]
    #[Group('Q-IT-18.AC02.TC05')]
    #[DataProvider('countriesAbroad')]
    public function testACriticalCertBundAdvisoryOnAProductKeepsItsLevelAbroad(Scope $scope): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::cb1(), self::filler('2026-12-12T08:00:00.000Z')));
        $harness->http->respond(self::CB1_DOCUMENT, self::csaf(self::CB1_SUMMARY));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), $scope, self::NOW);

        self::assertSame(['WID-SEC-2026-5413'], self::ids($snapshot));
        $item = self::advisory($snapshot, 0);
        self::assertSame(['CERT-Bund', 'mobile', 4, self::CB1_SUMMARY], [$item->common->source, $item->category?->value, $item->level?->rank, $item->summary]);
    }

    /** @return iterable<string, array{string, string, Scope}> title, its category, the country asked */
    public static function bacsEntriesOnAccountsAndPayment(): iterable
    {
        yield 'Q-IT-18.AC03.TC01 accounts, at home' => ['Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf', 'accounts', Scope::CH];
        yield 'Q-IT-18.AC03.TC02 accounts, in DE' => ['Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf', 'accounts', Scope::DE];
        yield 'Q-IT-18.AC03.TC03 accounts, in AT' => ['Kryptowallet-Phishing: Briefe mit QR-Code im Umlauf', 'accounts', Scope::AT];
        yield 'Q-IT-18.AC03.TC04 payment, at home' => ['Betrugsversuche im E-Banking nehmen zu', 'payment', Scope::CH];
        yield 'Q-IT-18.AC03.TC05 payment, in DE' => ['Betrugsversuche im E-Banking nehmen zu', 'payment', Scope::DE];
        yield 'Q-IT-18.AC03.TC06 payment, in AT' => ['Betrugsversuche im E-Banking nehmen zu', 'payment', Scope::AT];
    }

    #[Group('Q-IT-18.AC03.TC01')]
    #[Group('Q-IT-18.AC03.TC02')]
    #[Group('Q-IT-18.AC03.TC03')]
    #[Group('Q-IT-18.AC03.TC04')]
    #[Group('Q-IT-18.AC03.TC05')]
    #[Group('Q-IT-18.AC03.TC06')]
    #[Group('Q-IT-19.AC01.TC01')]
    #[Group('Q-IT-19.AC01.TC02')]
    #[Group('Q-IT-19.AC01.TC03')]
    #[Group('Q-IT-19.AC01.TC04')]
    #[Group('Q-IT-19.AC01.TC05')]
    #[Group('Q-IT-19.AC01.TC06')]
    #[DataProvider('bacsEntriesOnAccountsAndPayment')]
    public function testAdvisoriesOnAccountsAndPaymentAreDeliveredInEveryCountryToo(string $title, string $category, Scope $scope): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::BACS_PAGE, self::bacsPage(self::bacsCard('18. Dezember 2026', $title, '/de/meldung', 'Kurztext.')));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), $scope, self::NOW);

        self::assertSame([$category], self::categories($snapshot));
        self::assertSame('BACS', self::advisory($snapshot, 0)->common->source);
        self::assertSame('CH', self::advisory($snapshot, 0)->jsonSerialize()['affectedCountry'] ?? null, 'Q-IT-19: it concerns the country of its issuer, wherever it is shown');
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    #[Group('Q-IT-18.AC03.TC07')]
    #[Group('Q-IT-18.AC03.TC08')]
    #[Group('Q-IT-18.AC03.TC09')]
    #[Group('Q-IT-19.AC01.TC07')]
    #[Group('Q-IT-19.AC01.TC08')]
    #[Group('Q-IT-19.AC01.TC09')]
    #[DataProvider('scopes')]
    public function testAGermanAdvisoryOnAccountsIsDeliveredInEveryCountry(Scope $scope): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::BUERGERCERT_FEED, self::rss(self::bcTitled('Phishing-Welle im Namen der Sparkassen')));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), $scope, self::NOW);

        self::assertSame(['accounts'], self::categories($snapshot));
        self::assertSame('DE', self::advisory($snapshot, 0)->jsonSerialize()['affectedCountry'] ?? null);
    }

    #[Group('Q-IT-18.AC04.TC01')]
    public function testNewestFirstAcrossTheAuthoritiesOfAllCountries(): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::CSW_FEED, self::rss(self::csw1()));
        $harness->http->respond(self::BUERGERCERT_FEED, self::rss(self::bc1()));
        $harness->http->respond(self::CERT_AT_FEED, self::rss(self::ca1()));
        $harness->http->respond(self::BACS_PAGE, self::bacsPage(self::bacsCard('15. Dezember 2026', 'Schwachstelle in QNAP-Geräten: Updates einspielen', '/de/qnap', 'Kurztext.')));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::AT, self::NOW);

        self::assertSame(['WID-TW-2026-0413', 'https://www.bacs.admin.ch/de/qnap', self::CSW1_LINK, self::CA1_LINK], self::ids($snapshot));
    }

    #[Group('Q-IT-14.AC04.TC01')]
    #[Group('Q-IT-14.AC04.TC02')]
    #[Group('Q-IT-14.AC04.TC03')]
    #[DataProvider('scopes')]
    public function testTheOverviewCountsOnlyTheAdvisoriesOfTheOwnAuthorities(Scope $scope): void
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::BUERGERCERT_FEED, self::rss(self::bc2()));
        $harness->http->respond(self::CERT_AT_FEED, self::rss(self::ca1()));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), $scope, self::NOW);

        self::assertSame(['WID-TW-2026-0412', self::CA1_LINK], self::ids($snapshot), 'every country delivers both');
        $expected = match ($scope) {
            Scope::DE => [1, 1, '2026-12-14T11:05:00Z'],
            Scope::AT => [1, 1, '2026-12-10T22:01:17Z'],
            default => [0, 0, null],
        };
        $overview = self::overview($snapshot);
        self::assertSame($expected, [$overview['count'], $overview['categories']['browser'], $overview['newest']]);
    }

    /** @return array<string, mixed> stats.overview of the snapshot */
    private static function overview(Snapshot $snapshot): array
    {
        $stats = json_decode((string) json_encode($snapshot->stats), true);
        self::assertIsArray($stats);
        self::assertIsArray($stats['overview'] ?? null);

        return $stats['overview'];
    }

    #[Group('Q-IT-16.AC01.TC01')]
    public function testACertBundAdvisoryTakesItsShortTextFromItsDocument(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::cb1()));
        $harness->http->respond(self::CB1_DOCUMENT, self::csaf(self::CB1_SUMMARY));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame(self::CB1_SUMMARY, self::advisory($snapshot, 0)->summary);
        self::assertSame([self::CB1_DOCUMENT], self::requested($harness, self::CSAF));
    }

    /** @return iterable<string, array{string|FailureKind}> */
    public static function unusableDocuments(): iterable
    {
        yield 'Q-IT-16.AC02.TC01 document fails' => [FailureKind::ServerError];
        yield 'Q-IT-16.AC02.TC02 not JSON' => ['<html><body>Wartung</body></html>'];
        yield 'Q-IT-16.AC02.TC03 no summary note' => [self::csaf(null)];
    }

    #[Group('Q-IT-16.AC02.TC01')]
    #[Group('Q-IT-16.AC02.TC02')]
    #[Group('Q-IT-16.AC02.TC03')]
    #[DataProvider('unusableDocuments')]
    public function testAnUnusableDocumentLeavesTheAdvisoryWithoutShortText(string|FailureKind $document): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(self::cb1()));
        $harness->http->respond(self::CB1_DOCUMENT, $document);
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame(['WID-SEC-2026-5413'], self::ids($snapshot));
        self::assertNull(self::advisory($snapshot, 0)->summary);
        self::assertSame(FeedStatus::Ok, $snapshot->status);
    }

    #[Group('Q-IT-16.AC03.TC01')]
    public function testNoDocumentIsAskedForAdvisoriesThatAreNotDelivered(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CSAF, self::csaf(self::CB1_SUMMARY));
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(
            self::cb('WID-SEC-2026-5424', self::CB1_TITLE, 'hoch', '2026-12-18T12:50:46.908Z'),
            self::cb('WID-SEC-2026-4001', self::CB1_TITLE, 'kritisch', '2026-12-12T08:00:00.000Z'),
        ));
        $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertSame([], self::requested($harness, self::CSAF));
    }

    /** @return iterable<string, array{string, int}> published of CB1 in the second run, requests for its document */
    public static function secondRuns(): iterable
    {
        yield 'Q-IT-16.AC04.TC01 kept' => [self::CB1_PUBLISHED, 1];
        yield 'Q-IT-16.AC04.TC02 updated advisory' => ['2026-12-20T09:40:00.000Z', 2];
    }

    #[Group('Q-IT-16.AC04.TC01')]
    #[Group('Q-IT-16.AC04.TC02')]
    #[DataProvider('secondRuns')]
    public function testADocumentIsAskedAgainOnlyForAnUpdatedAdvisory(string $publishedThen, int $documentRequests): void
    {
        $http = new FakeHttpClient();
        $http->respond(self::CERT_BUND, self::certBundPage(self::cb1(), self::filler('2026-12-12T08:00:00.000Z')));
        $http->respond(self::CB1_DOCUMENT, self::csaf(self::CB1_SUMMARY));
        $chain = new RefreshChain($http, new CollectingLogger(), new FakeClock(UtcInstant::fromIso('2026-12-20T09:25:00Z')));
        $this->lane($chain, '2026-12-20T09:25:00Z');
        $http->respond(self::CERT_BUND, self::certBundPage(self::cb('WID-SEC-2026-5413', self::CB1_TITLE, 'kritisch', $publishedThen), self::filler('2026-12-12T08:00:00.000Z')));
        $this->lane($chain, self::NOW);

        $asked = array_count_values(array_map(static fn($request): string => $request->url, $http->requests));
        // The list in both runs for each of the three countries; the countries share the documents that were read.
        self::assertSame([6, $documentRequests], [$asked[self::CERT_BUND . '0'] ?? 0, $asked[self::CB1_DOCUMENT] ?? 0]);
    }

    #[Group('Q-IT-16.AC05.TC01')]
    public function testAtMostTenDocumentsPerRun(): void
    {
        $harness = $this->germanyHarness(self::rss(), self::rss());
        $harness->http->respond(self::CSAF, self::csaf(self::CB1_SUMMARY));
        $advisories = array_map(static fn(int $n): string => self::cb(sprintf('WID-SEC-2026-54%02d', $n), self::CB1_TITLE, 'kritisch', sprintf('2026-12-18T12:%02d:00.000Z', 30 - $n)), range(1, 12));
        $harness->http->respond(self::CERT_BUND . '0', self::certBundPage(...$advisories));
        $snapshot = $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, self::NOW);

        self::assertCount(10, self::requested($harness, self::CSAF));
        $withText = array_filter($snapshot->items, static fn($item): bool => $item instanceof AdvisoryItem && $item->summary !== null);
        self::assertSame([12, 10], [count($snapshot->items), count($withText)]);
    }

    /** The CSAF document of an advisory as CERT-Bund publishes it, reduced to its notes; null: without the note "Angriff". */
    private static function csaf(?string $summary): string
    {
        $notes = [
            ['category' => 'legal_disclaimer', 'text' => 'Das BSI ist als Anbieter für die eigenen, zur Nutzung bereitgestellten Inhalte nach den allgemeinen Gesetzen verantwortlich.'],
            ['category' => 'description', 'title' => 'Produktbeschreibung', 'text' => 'Das Apple iOS ist das Betriebssystem für das iPhone.'],
        ];
        if ($summary !== null) {
            $notes[] = ['category' => 'summary', 'title' => 'Angriff', 'text' => $summary];
        }

        return (string) json_encode(['document' => ['category' => 'csaf_base', 'lang' => 'de-DE', 'notes' => $notes, 'title' => self::CB1_TITLE]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** BC1 with another title. */
    private static function bcTitled(string $title): string
    {
        return self::bcEntry('WID-TW-2026-0413', $title, self::BC1_LINK, self::BC1_TEXT, 'Fri, 18 Dec 2026 12:40:46 GMT');
    }

    /** @return list<?string> */
    private static function categories(Snapshot $snapshot): array
    {
        return array_map(static fn($item): ?string => $item instanceof AdvisoryItem ? $item->category?->value : null, $snapshot->items);
    }

    /** Germany with the sources of its own authorities answering as given; CERT-Bund with an empty page unless a case sets it, CERT.at and BACS with nothing shown. */
    private function germany(string|FailureKind $warnings, string|FailureKind $buergerCert, string $now = self::NOW, ?string $certBund = null): Snapshot
    {
        $harness = $this->germanyHarness($warnings, $buergerCert);
        if ($certBund !== null) {
            $harness->http->respond(self::CERT_BUND . '0', $certBund);
        }

        return $harness->snapshot(LayerId::from('itsecurity'), Scope::DE, $now);
    }

    private function germanyHarness(string|FailureKind $warnings, string|FailureKind $buergerCert): LayerHarness
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::CSW_FEED, $warnings);
        $harness->http->respond(self::BUERGERCERT_FEED, $buergerCert);

        return $harness;
    }

    /** A harness in which every source answers with nothing the layer shows; a case sets the answers it is about. */
    private static function quietHarness(): LayerHarness
    {
        $harness = new LayerHarness();
        self::quiet($harness->http);

        return $harness;
    }

    /** Every source of the layer answers, in every country, with nothing the layer shows (Q-IT-18). */
    private static function quiet(FakeHttpClient $http): void
    {
        $http->respond(self::CSW_FEED, self::rss());
        $http->respond(self::BUERGERCERT_FEED, self::rss());
        $http->respond(self::CERT_AT_FEED, self::rss());
        // A page without a readable entry would be a failed fetch (Q-IT-08); this entry is too old to be shown.
        $http->respond(self::BACS_PAGE, self::bacsPage(self::bacsCard('3. Januar 2022', 'Alte Meldung', '/de/alte-meldung', 'Kurztext.')));
        // The interface answers every page; one a case does not name is empty.
        foreach ([0, 1, 2] as $number) {
            $http->respond(self::CERT_BUND . $number, self::certBundPage());
        }
    }

    /**
     * The addresses a run asked that start like this, in the order of the requests.
     *
     * @return list<string>
     */
    private static function requested(LayerHarness $harness, string $urlPrefix): array
    {
        $urls = array_map(static fn($request): string => $request->url, $harness->http->requests);

        return array_values(array_filter($urls, static fn(string $url): bool => str_starts_with($url, $urlPrefix)));
    }

    private function austria(string|FailureKind $feed, string $now = self::NOW): Snapshot
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::CERT_AT_FEED, $feed);

        return $harness->snapshot(LayerId::from('itsecurity'), Scope::AT, $now);
    }

    private function switzerland(string $page, string $now): Snapshot
    {
        $harness = self::quietHarness();
        $harness->http->respond(self::BACS_PAGE, $page);

        return $harness->snapshot(LayerId::from('itsecurity'), Scope::CH, $now);
    }

    private static function advisory(Snapshot $snapshot, int $index): AdvisoryItem
    {
        $item = $snapshot->items[$index] ?? null;
        self::assertInstanceOf(AdvisoryItem::class, $item);

        return $item;
    }

    /** @return list<string> */
    private static function ids(Snapshot $snapshot): array
    {
        return array_map(static fn($item): string => $item->common()->id, $snapshot->items);
    }

    private static function rss(string ...$entries): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Feed</title>' . implode('', $entries) . '</channel></rss>';
    }

    private static function csw1(): string
    {
        return self::cswEntry(self::CSW1_LINK, self::CSW1_TITLE, 'Fri, 11 Dec 2026 12:25:00 +0100');
    }

    private static function bc1(): string
    {
        return self::bcEntry('WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen', self::BC1_LINK, self::BC1_TEXT, 'Fri, 18 Dec 2026 12:40:46 GMT');
    }

    private static function bc2(): string
    {
        return self::bcEntry('WID-TW-2026-0412', 'Google Chrome: Mehrere Schwachstellen', self::BC2_LINK, 'Ein Angreifer kann mehrere Schwachstellen in Google Chrome ausnutzen, um schädlichen Programmcode auszuführen.', 'Mon, 14 Dec 2026 11:05:00 GMT');
    }

    private static function ca1(): string
    {
        return self::certAtEntry(self::CA1_LINK, self::CA1_TITLE, 'Thu, 10 Dec 2026 22:01:17 GMT');
    }

    private static function cb1(): string
    {
        return self::cb('WID-SEC-2026-5413', self::CB1_TITLE, 'kritisch', self::CB1_PUBLISHED);
    }

    /** An advisory as the CERT-Bund interface lists it. */
    private static function cb(string $name, string $title, string $classification, string $published): string
    {
        return (string) json_encode([
            'basescore' => 98,
            'classification' => $classification,
            'cves' => ['CVE-2026-129922'],
            'name' => $name,
            'noPatch' => false,
            'productNames' => ['ServiceNow AI Platform'],
            'published' => $published,
            'status' => 'NEU',
            'temporalscore' => 0,
            'title' => $title,
            'uuid' => '1eec4e7a-542b-4061-ab55-b6acaed77716',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** An advisory that is not shown and only says how far back its page reaches. */
    private static function filler(string $published): string
    {
        return self::cb('WID-SEC-2026-0001', 'NeoVIM: Schwachstelle ermöglicht Ausführen von beliebigem Programmcode', 'mittel', $published);
    }

    /** A page of the CERT-Bund interface, newest first; the interface has many more pages. */
    private static function certBundPage(string ...$advisories): string
    {
        return '{"content":[' . implode(',', $advisories) . '],"page":{"size":1000,"number":0,"totalElements":16960,"totalPages":17}}';
    }

    /** The page of a BSI warning as the site renders it (2026-12-20), with the given block for its level. */
    private static function warningPage(string $riskLevel): string
    {
        return '<!doctype html><html lang="de"><head><meta charset="UTF-8"/><title>BSI - ' . self::CSW1_TITLE . '</title></head><body><main><div class="c-rich-text l-content-wrapper">'
            . "\n  <h1>" . self::CSW1_TITLE . "</h1>\n  " . $riskLevel . "\n  " . '<h2 class="description">Beschreibung</h2><p>Am Abend des 10. Dezember 2026 informierte Microsoft in einem Advisory über eine Zero-Day Schwachstelle.</p>'
            . '</div></main></body></html>';
    }

    private static function ba1(): string
    {
        return self::bacsCard('18. November 2026', self::BA1_TITLE, '/de/warnung-java-2-de', self::BA1_TEXT);
    }

    /** An entry as the feed of the BSI Cyber-Sicherheitswarnungen has it: guid, title, link and date only. */
    private static function cswEntry(string $link, string $title, string $pubDate): string
    {
        return '<item><guid isPermaLink="true">' . self::xml($link) . '</guid><title>' . self::xml($title) . '</title><link>' . self::xml($link) . '</link><pubDate>' . $pubDate . '</pubDate></item>';
    }

    /** An entry as the Bürger-CERT feed has it: its number in <id>, no guid. */
    private static function bcEntry(string $id, string $title, string $link, string $description, string $pubDate): string
    {
        return '<item><title>' . self::xml($title) . '</title><link>' . self::xml($link) . '</link><id>' . $id . '</id><description>' . $description . '</description><pubDate>' . $pubDate . '</pubDate></item>';
    }

    /** An entry as the CERT.at feed has it: the whole text of the warning as escaped HTML. */
    private static function certAtEntry(string $link, string $title, string $pubDate): string
    {
        $text = '<h2 class="block">Beschreibung</h2><p class="block">Microsoft hat Sicherheitsupdates veröffentlicht.</p>'
            . '<h2 class="block">Auswirkungen</h2><p class="block">Ausführung von Code aus der Ferne.</p>'
            . '<h2 class="block">Abhilfe</h2><p class="block">Einspielen der Updates.</p>';

        return '<item><title>' . self::xml($title) . '</title><link>' . self::xml($link) . '</link><description>' . self::xml($text) . '</description><pubDate>' . $pubDate . '</pubDate><guid>' . self::xml($link) . '</guid></item>';
    }

    /** The page "Aktuelle Vorfälle" with its frame, as the site renders it (2026-12-20). */
    private static function bacsPage(string ...$cards): string
    {
        return '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>Aktuelle Vorfälle</title></head><body><main id="main-content">'
            . '<section class="hero hero--default"><h1 class="h1 hero__title">Aktuelle Vorfälle</h1></section>'
            . '<div identifier="teaser-container"><div class="grid grid--responsive-cols-3 gap--responsive"><!--[-->' . implode('', $cards) . '<!--]--></div></div>'
            . '</main></body></html>';
    }

    private static function bacsCard(string $date, string $title, string $link, string $summary): string
    {
        return '<!--[--><div tabindex="-1" class="card card--default card--clickable color--text-900" id="doc-1k7ms7dt20" identifier="teaser-item" language="de" ispublicationdatehidden="false" contenttype="content-page">'
            . '<div class="card__image"><!--[--><!----><img alt src="https://prod-bacsch-hcms-sdweb.imgix.net/dam/de/sd-web/foto.jpg?w=1024&amp;auto=format"><!--]--></div><!---->'
            . '<div class="card__content"><div class="card__body"><p class="meta-info"><!--[--><span class="meta-info__item">' . $date . '</span><!--]--></p>'
            . '<div class="card__title"><!--[--><h3 class="">' . $title . '</h3><!--]--></div>'
            . '<div class="card__description"><!--[--><p class="font--regular">' . $summary . '</p><!--]--></div></div>'
            . '<div class="card__footer"><div class="card__footer__info"><!--[--><span></span><!--]--></div><div class="card__footer__action">'
            . '<a class="btn btn--outline btn--base btn--icon-only" href="' . $link . '" target="_self" aria-label="Mehr über «' . $title . '»" aria-disabled="false" tabindex="0" aria-hidden="false">'
            . '<span class="btn__text">Mehr über «' . $title . '»</span></a></div></div></div></div><!--]-->';
    }

    private static function xml(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
