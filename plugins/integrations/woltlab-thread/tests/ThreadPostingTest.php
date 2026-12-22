<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration\Tests;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Plugin\WoltlabThreadIntegration\ForumClient;
use CommonSight\Plugin\WoltlabThreadIntegration\ForumSettings;
use CommonSight\Plugin\WoltlabThreadIntegration\Paragraph;
use CommonSight\Plugin\WoltlabThreadIntegration\ThreadDraft;
use CommonSight\Plugin\WoltlabThreadIntegration\ThreadWriter;
use CommonSight\Plugin\WoltlabThreadIntegration\WoltlabThread;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Title and first post of the threads as labelled fields, the link to the entry in the Lagezentrum, the labels for the
 * forum and the preview (doc/testcases/X-WT-14.testcases.md: X-WT-05, X-WT-06, X-WT-07, X-WT-11, X-WT-12, X-WT-14,
 * X-WT-15); the forum package is a fake here.
 */
final class ThreadPostingTest extends TestCase
{
    private const FORUM = 'https://previval.org/forum/';
    private const ENDPOINT = self::FORUM . 'index.php?commonsight-thread/';
    private const SESSION = 'c2lnbmF0dXJl-AQIDBAUGBwgJCgsMDQ4PEBESExQV';
    private const SETTINGS = ['forumUrl' => self::FORUM, 'board' => 69, 'advisoryBoard' => 70, 'secret' => 'geheim-geheim-geheim-geheim-geheim-1', 'cookie' => 'wsc_user_session'];
    private const PAGE = 'https://lagezentrum.example/';
    private const W_CONTENT = 'Warnung gilt oberhalb von 1200 m ü.M.';
    private const W_ADVICE = 'Das Auto auf Wintertauglichkeit prüfen (Winterreifen).';
    private const W_LINK = 'https://meteoalarm.org/de/live/region/CH';
    private const E1_LINK = 'https://wid.cert-bund.de/portal/wid/kurzinformationen?id=1';
    private const E1_SUMMARY = 'Google hat mehrere Schwachstellen in Chrome behoben.';

    // X-WT-05: title of a warning

    #[Group('X-WT-05.AC10.TC01')]
    public function testXWT05AC10TC01TheTagNamesCountryAndLevel(): void
    {
        self::assertSame('[CH WARNSTUFE GELB] Schneefall: Bregaglia', $this->draft($this->w())->title);
    }

    #[Group('X-WT-05.AC10.TC02')]
    public function testXWT05AC10TC02AHazardNamedByTheSourceKeepsItsText(): void
    {
        $draft = $this->draft($this->w1(['hazard' => ['key' => 'hazard.source', 'params' => ['text' => 'Murgang']]]));

        self::assertSame('[AT WARNSTUFE ORANGE] Murgang: Wien, Niederösterreich', $draft->title);
    }

    #[Group('X-WT-05.AC10.TC03')]
    public function testXWT05AC10TC03AnUnknownHazardIsReplacedByTheTitleOfTheWarning(): void
    {
        $draft = $this->draft($this->w1(['hazard' => ['key' => 'source.other.hazard.x']]));

        self::assertSame('[AT WARNSTUFE ORANGE] Gewitterwarnung · Orange: Wien, Niederösterreich', $draft->title);
    }

    #[Group('X-WT-05.AC11.TC01')]
    public function testXWT05AC11TC01WithoutColourTheTitleTakesTheSeverity(): void
    {
        $draft = $this->draft($this->w(['awareness' => null, 'severity' => 'Severe', 'hazard' => ['key' => 'source.bbk-mowas.hazard.flood'], 'area' => 'Wallis']));

        self::assertSame('[CH WARNSTUFE SCHWER] Hochwasser: Wallis', $draft->title);
        self::assertSame('Warnstufe: Schwer', $draft->lines()[0]);
    }

    #[Group('X-WT-05.AC11.TC02')]
    public function testXWT05AC11TC02ALevelWithSharpSIsWrittenWithDoubleS(): void
    {
        $draft = $this->draft($this->w(['awareness' => null, 'severity' => 'Moderate']));

        self::assertSame('[CH WARNSTUFE MÄSSIG] Schneefall: Bregaglia', $draft->title);
        self::assertSame('Warnstufe: Mäßig', $draft->lines()[0]);
    }

    #[Group('X-WT-05.AC12.TC01')]
    public function testXWT05AC12TC01ALongTitleIsCutTo255CharactersWithAnEllipsis(): void
    {
        $title = $this->draft($this->w(['area' => str_repeat('Ä', 300)]))->title;

        self::assertSame(255, mb_strlen($title));
        self::assertStringStartsWith('[CH WARNSTUFE GELB] Schneefall: ÄÄÄ', $title);
        self::assertStringEndsWith('Ä…', $title);
    }

    // X-WT-06: first post of a warning

    #[Group('X-WT-06.AC04.TC01')]
    public function testXWT06AC04TC01TheFieldsOfAWarningInTheirOrder(): void
    {
        $draft = $this->draft($this->w());

        self::assertSame([
            'Warnstufe: Gelb',
            'Warnung vor: Schneefall',
            'Warnregion: Bregaglia',
            'Gültig ab: 19.12., 18:00',
            'Gültig bis: 20.12., 12:00',
            "Warninhalt:\n" . self::W_CONTENT,
            "Maßnahmenempfehlung:\n" . self::W_ADVICE,
            'Originalquelle: MeteoAlarm',
            'Im Lagezentrum ansehen',
        ], $draft->lines());
        self::assertSame(
            [['MeteoAlarm', self::W_LINK], ['Im Lagezentrum ansehen', self::PAGE . '?country=CH&view=events&q=Bregaglia']],
            self::links($draft),
        );
    }

    #[Group('X-WT-06.AC04.TC02')]
    public function testXWT06AC04TC02TimesOfAnotherCountryAndItsSource(): void
    {
        $lines = $this->draft($this->w1())->lines();

        self::assertContains('Gültig ab: 28.09., 12:00', $lines);
        self::assertContains('Gültig bis: 29.09., 08:00', $lines);
        self::assertContains('Originalquelle: GeoSphere Austria', $lines);
    }

    #[Group('X-WT-06.AC04.TC03')]
    public function testXWT06AC04TC03WithoutALinkTheSourceStaysAsText(): void
    {
        $draft = $this->draft($this->w(['url' => null]));

        self::assertContains('Originalquelle: MeteoAlarm', $draft->lines());
        self::assertContains(
            ['text' => 'Originalquelle: MeteoAlarm', 'label' => 'Originalquelle:'],
            array_map(static fn(Paragraph $p): array => $p->jsonSerialize(), $draft->paragraphs),
        );
    }

    #[Group('X-WT-06.AC05.TC01')]
    public function testXWT06AC05TC01WithoutEndAndAdviceTheirFieldsAreLeftOut(): void
    {
        $lines = $this->draft($this->w(['expires' => null, 'sections' => [['heading' => 'description', 'text' => self::W_CONTENT]]]))->lines();

        self::assertSame([], self::starting($lines, 'Gültig bis:', 'Maßnahmenempfehlung:'));
        self::assertContains('Gültig ab: 19.12., 18:00', $lines);
        self::assertContains("Warninhalt:\n" . self::W_CONTENT, $lines);
    }

    #[Group('X-WT-06.AC05.TC02')]
    public function testXWT06AC05TC02WithoutTextsTheSourceFollowsTheValidity(): void
    {
        $lines = $this->draft($this->w(['sections' => []]))->lines();

        self::assertSame([], self::starting($lines, 'Warninhalt:', 'Maßnahmenempfehlung:'));
        self::assertSame('Originalquelle: MeteoAlarm', $lines[array_search('Gültig bis: 20.12., 12:00', $lines, true) + 1]);
    }

    #[Group('X-WT-06.AC05.TC03')]
    public function testXWT06AC05TC03WithoutABeginningTheEndFollowsTheRegion(): void
    {
        $lines = $this->draft($this->w(['onset' => null]))->lines();

        self::assertSame([], self::starting($lines, 'Gültig ab:'));
        self::assertSame('Gültig bis: 20.12., 12:00', $lines[array_search('Warnregion: Bregaglia', $lines, true) + 1]);
    }

    #[Group('X-WT-06.AC06.TC01')]
    public function testXWT06AC06TC01TheTextsAreSortedIntoContentAndAdvice(): void
    {
        $lines = $this->draft($this->w(['sections' => [
            ['heading' => 'description', 'text' => 'A'],
            ['heading' => 'situation', 'text' => 'B'],
            ['heading' => 'advice', 'text' => 'C'],
            ['heading' => 'impact', 'text' => 'D'],
        ]]))->lines();

        self::assertContains("Warninhalt:\nA\nB\nD", $lines);
        self::assertContains("Maßnahmenempfehlung:\nC", $lines);
    }

    #[Group('X-WT-06.AC06.TC02')]
    public function testXWT06AC06TC02AnUpdateIsContentAndTwoAdviceTextsStayTogether(): void
    {
        $lines = $this->draft($this->w(['sections' => [
            ['heading' => 'update', 'text' => 'U'],
            ['heading' => 'advice', 'text' => 'C1'],
            ['heading' => 'advice', 'text' => 'C2'],
        ]]))->lines();

        self::assertContains("Warninhalt:\nU", $lines);
        self::assertContains("Maßnahmenempfehlung:\nC1\nC2", $lines);
    }

    // X-WT-11: title of an IT security entry

    #[Group('X-WT-11.AC05.TC01')]
    public function testXWT11AC05TC01TheTitleStartsWithTheTagItSecurity(): void
    {
        $draft = $this->draft($this->e1(['title' => 'DrayTek Vigor: Mehrere Schwachstellen']));

        self::assertSame('[IT-SECURITY] DrayTek Vigor: Mehrere Schwachstellen', $draft->title);
    }

    #[Group('X-WT-11.AC06.TC01')]
    public function testXWT11AC06TC01ATitleOf300CharactersIsCutTo255WithAnEllipsis(): void
    {
        self::assertSame('[IT-SECURITY] ' . str_repeat('Ä', 240) . '…', $this->draft($this->e1(['title' => str_repeat('Ä', 300)]))->title);
    }

    #[Group('X-WT-11.AC06.TC02')]
    public function testXWT11AC06TC02ATitleThatFillsThe255CharactersStays(): void
    {
        self::assertSame('[IT-SECURITY] ' . str_repeat('Ä', 241), $this->draft($this->e1(['title' => str_repeat('Ä', 241)]))->title);
    }

    #[Group('X-WT-11.AC07.TC01')]
    #[Group('X-WT-11.AC07.TC02')]
    #[Group('X-WT-11.AC07.TC03')]
    public function testXWT11AC07AGeneralEntryNamesNoCountryWhereverItIsShown(): void
    {
        self::assertSame(
            array_fill(0, 3, '[IT-SECURITY] Google Chrome: Mehrere Schwachstellen'),
            array_map(fn(Scope $scope): string => $this->draft($this->e1([], $scope))->title, [Scope::DE, Scope::AT, Scope::CH]),
        );
    }

    #[Group('X-WT-11.AC08.TC01')]
    #[Group('X-WT-11.AC08.TC02')]
    #[Group('X-WT-11.AC08.TC03')]
    public function testXWT11AC08ACountryRelatedEntryNamesTheCountryItConcernsWhereverItIsShown(): void
    {
        $phishing = ['title' => 'Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)', 'category' => 'accounts', 'affectedCountry' => 'CH'];

        self::assertSame(
            array_fill(0, 3, '[CH IT-SECURITY] Phishing im Namen der Eidgenössischen Steuerverwaltung (ESTV)'),
            array_map(fn(Scope $scope): string => $this->draft($this->e1($phishing, $scope))->title, [Scope::CH, Scope::DE, Scope::AT]),
        );
    }

    #[Group('X-WT-16.AC01.TC01')]
    #[Group('X-WT-16.AC01.TC02')]
    #[Group('X-WT-16.AC01.TC03')]
    public function testXWT16AC01AnEntryHasOneKeyForAllCountries(): void
    {
        $keys = [];
        foreach ([Scope::DE, Scope::AT, Scope::CH] as $scope) {
            $http = new FakeHttpClient();
            $http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4712/"}');
            $this->thread($http)->run('advisory-thread', $this->e1([], $scope));
            $keys[] = json_decode((string) $http->requests[0]->body?->content, true)['key'];
        }

        self::assertSame(array_fill(0, 3, 'DE|itsecurity|bsi-buergercert:2026-0815'), $keys);
    }

    #[Group('X-WT-16.AC02.TC01')]
    public function testXWT16AC02TC01AWarningKeepsTheKeyOfItsCountry(): void
    {
        $http = new FakeHttpClient();
        $http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4711/"}');
        $this->thread($http)->run('thread', $this->w());

        self::assertSame('CH|warnings|meteoalarm:ch1', json_decode((string) $http->requests[0]->body?->content, true)['key']);
    }

    #[Group('X-WT-05.AC13.TC01')]
    public function testXWT05AC13TC01AWarningOfTheBorderZoneNamesItsOwnCountry(): void
    {
        $subject = $this->subject('warnings', Scope::Border, ['kind' => 'warning', 'id' => 'appa-bz:1', 'title' => 'Schneefall', 'url' => self::W_LINK, 'regionIds' => [], 'country' => 'IT', 'hazard' => ['key' => 'hazard.snow'], 'severity' => 'Moderate', 'awareness' => 'yellow', 'area' => 'Vinschgau', 'sections' => []]);

        self::assertSame('[IT WARNSTUFE GELB] Schnee: Vinschgau', $this->draft($subject)->title);
    }

    // X-WT-12: first post of an IT security entry

    #[Group('X-WT-12.AC05.TC01')]
    public function testXWT12AC05TC01TheFieldsOfAnEntryInTheirOrder(): void
    {
        $draft = $this->draft($this->e1());

        self::assertSame([
            'Warnstufe: Schwer',
            'Betrifft: Browser',
            'Veröffentlicht: 18.12., 09:15',
            "Beschreibung:\n" . self::E1_SUMMARY,
            'Originalquelle: BSI / Bürger-CERT',
            'Im Lagezentrum ansehen',
        ], $draft->lines());
        self::assertSame(
            [['BSI / Bürger-CERT', self::E1_LINK], ['Im Lagezentrum ansehen', self::PAGE . '?country=DE&view=itsecurity&q=WID-TW-2026-0412']],
            self::links($draft),
        );
    }

    /** @return iterable<string, array{int, string, string, string}> */
    public static function levelsAndCategories(): iterable
    {
        yield 'rank 1, mobile' => [1, 'mobile', 'Warnstufe: Gering', 'Betrifft: Smartphone & Tablet'];
        yield 'rank 2, payment' => [2, 'payment', 'Warnstufe: Mäßig', 'Betrifft: Online-Banking & Bezahlen'];
        yield 'rank 4, accounts' => [4, 'accounts', 'Warnstufe: Extrem', 'Betrifft: Konten & Online-Dienste'];
    }

    #[Group('X-WT-12.AC05.TC02')]
    #[DataProvider('levelsAndCategories')]
    public function testXWT12AC05TC02LevelAndCategoryInTheWordingOfTheCard(int $rank, string $category, string $level, string $affects): void
    {
        $lines = $this->draft($this->e1(['level' => ['rank' => $rank, 'label' => 'x'], 'category' => $category]))->lines();

        self::assertSame([$level, $affects], [$lines[0], $lines[1]]);
    }

    #[Group('X-WT-12.AC05.TC03')]
    public function testXWT12AC05TC03TimeAndLinkOfAnotherCountry(): void
    {
        $draft = $this->draft($this->e1(['time' => '2026-07-01T22:30:00Z'], Scope::CH));

        self::assertContains('Veröffentlicht: 02.07., 00:30', $draft->lines());
        self::assertStringStartsWith(self::PAGE . '?country=CH&view=itsecurity&q=', (string) self::pageLink($draft));
    }

    #[Group('X-WT-12.AC06.TC01')]
    public function testXWT12AC06TC01WithoutLevelThePostStartsWithWhatIsAffected(): void
    {
        self::assertSame([
            'Betrifft: Browser',
            'Veröffentlicht: 18.12., 09:15',
            "Beschreibung:\n" . self::E1_SUMMARY,
            'Originalquelle: BSI / Bürger-CERT',
            'Im Lagezentrum ansehen',
        ], $this->draft($this->e1(['level' => null]))->lines());
    }

    #[Group('X-WT-12.AC06.TC02')]
    public function testXWT12AC06TC02WithoutShortTextTheSourceFollowsTheDate(): void
    {
        self::assertSame(
            ['Warnstufe: Schwer', 'Betrifft: Browser', 'Veröffentlicht: 18.12., 09:15', 'Originalquelle: BSI / Bürger-CERT', 'Im Lagezentrum ansehen'],
            $this->draft($this->e1(['summary' => null]))->lines(),
        );
    }

    // X-WT-14: link to the entry in the Lagezentrum

    #[Group('X-WT-14.AC01.TC01')]
    public function testXWT14AC01TC01TheLinkCarriesCountryRegionViewAndFilter(): void
    {
        self::assertSame(
            self::PAGE . '?country=AT&region=AT-9&view=events&q=Wien%2C+Nieder%C3%B6sterreich',
            self::pageLink($this->draft($this->w1())),
        );
    }

    #[Group('X-WT-14.AC01.TC02')]
    public function testXWT14AC01TC02AStartPageWithAQueryOfItsOwnKeepsIt(): void
    {
        self::assertSame(
            'https://previval.org/index.php?lagezentrum/&country=CH&view=events&q=Bregaglia',
            self::pageLink($this->draft($this->w([], 'https://previval.org/index.php?lagezentrum/'))),
        );
    }

    #[Group('X-WT-14.AC02.TC01')]
    public function testXWT14AC02TC01WithoutAnAreaTheTitleIsTheFilter(): void
    {
        $link = (string) self::pageLink($this->draft($this->w(['area' => null, 'title' => 'Sperrzone Blatten'])));

        self::assertStringEndsWith('&q=Sperrzone+Blatten', $link);
    }

    /** @return iterable<string, array{string, string}> area, expected filter */
    public static function filters(): iterable
    {
        $word = 'Abcdefghi';
        yield 'X-WT-14.AC03.TC01 139 characters' => [implode(' ', array_fill(0, 14, $word)), implode(' ', array_fill(0, 10, $word))];
        yield 'X-WT-14.AC03.TC02 100 characters' => [implode(' ', array_fill(0, 10, $word)) . 'X', implode(' ', array_fill(0, 10, $word)) . 'X'];
        yield 'X-WT-14.AC03.TC03 one long word' => [str_repeat('Ä', 120), str_repeat('Ä', 100)];
    }

    #[Group('X-WT-14.AC03.TC01')]
    #[Group('X-WT-14.AC03.TC02')]
    #[Group('X-WT-14.AC03.TC03')]
    #[DataProvider('filters')]
    public function testXWT14AC03ALongFilterEndsWithTheLastWholeWord(string $area, string $filter): void
    {
        parse_str((string) parse_url((string) self::pageLink($this->draft($this->w(['area' => $area]))), PHP_URL_QUERY), $query);

        self::assertSame($filter, $query['q']);
    }

    #[Group('X-WT-14.AC04.TC01')]
    public function testXWT14AC04TC01AnEntryWithoutNumberIsFoundByItsTitle(): void
    {
        self::assertSame(
            self::PAGE . '?country=DE&view=itsecurity&q=Google+Chrome%3A+Mehrere+Schwachstellen',
            self::pageLink($this->draft($this->e1(['reference' => null]))),
        );
    }

    // X-WT-15: labels for the forum; X-WT-07: preview

    #[Group('X-WT-15.AC02.TC01')]
    #[Group('X-WT-07.AC06.TC01')]
    public function testXWT15AC02TC01TheCallNamesTheLabelsAndThePreviewShowsTheSameAsPlainText(): void
    {
        $http = new FakeHttpClient();
        $http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4711/"}');
        $thread = $this->thread($http);

        $preview = $thread->preview('thread', $this->w());
        $thread->run('thread', $this->w());

        self::assertCount(1, $http->requests, 'the preview asks the forum nothing');
        $call = json_decode((string) $http->requests[0]->body?->content, true);
        self::assertSame('create', $call['op']);
        self::assertSame(
            ['Warnstufe:', 'Warnung vor:', 'Warnregion:', 'Gültig ab:', 'Gültig bis:', 'Warninhalt:', 'Maßnahmenempfehlung:', 'Originalquelle:', null],
            array_map(static fn(array $p): ?string => $p['label'] ?? null, $call['paragraphs']),
        );
        self::assertSame(
            ['Warnstufe: Gelb', 'Warnung vor: Schneefall', 'Warnregion: Bregaglia', 'Gültig ab: 19.12., 18:00', 'Gültig bis: 20.12., 12:00', "Warninhalt:\n" . self::W_CONTENT, "Maßnahmenempfehlung:\n" . self::W_ADVICE, 'Originalquelle: ', ''],
            array_column($call['paragraphs'], 'text'),
        );
        self::assertSame(['text' => 'MeteoAlarm', 'href' => self::W_LINK], $call['paragraphs'][7]['link']);
        // X-WT-07.AC06.TC01: the preview is the same title and the same lines, as plain text.
        self::assertSame('[CH WARNSTUFE GELB] Schneefall: Bregaglia', $preview->title);
        self::assertSame($preview->title, $call['title']);
        self::assertSame($preview->lines, array_map(static fn(array $p): string => $p['text'] . ($p['link']['text'] ?? ''), $call['paragraphs']));
        self::assertSame(['Originalquelle: MeteoAlarm', 'Im Lagezentrum ansehen'], array_slice($preview->lines, -2));
    }

    #[Group('X-WT-15.AC02.TC02')]
    #[Group('X-WT-07.AC05.TC01')]
    public function testXWT15AC02TC02TheCallForAnEntryNamesItsLabels(): void
    {
        $http = new FakeHttpClient();
        $http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4712/"}');
        $thread = $this->thread($http);

        $preview = $thread->preview('advisory-thread', $this->e1());
        $thread->run('advisory-thread', $this->e1());

        self::assertCount(1, $http->requests, 'the preview asks the forum nothing');
        $call = json_decode((string) $http->requests[0]->body?->content, true);
        self::assertSame(
            ['Warnstufe:', 'Betrifft:', 'Veröffentlicht:', 'Beschreibung:', 'Originalquelle:', null],
            array_map(static fn(array $p): ?string => $p['label'] ?? null, $call['paragraphs']),
        );
        foreach ($call['paragraphs'] as $paragraph) {
            // The last paragraph has no label, and there is nothing to start with.
            if (isset($paragraph['label'])) {
                self::assertStringStartsWith($paragraph['label'], $paragraph['text']);
            }
        }
        // X-WT-07.AC05.TC01
        self::assertSame('[IT-SECURITY] Google Chrome: Mehrere Schwachstellen', $preview->title);
        self::assertSame($preview->title, $call['title']);
        self::assertSame($preview->lines, array_map(static fn(array $p): string => $p['text'] . ($p['link']['text'] ?? ''), $call['paragraphs']));
    }

    private function draft(ActionSubject $subject): ThreadDraft
    {
        return (new ThreadWriter())->draft($subject);
    }

    private function thread(FakeHttpClient $http): WoltlabThread
    {
        $settings = ForumSettings::from(Decoded::of(self::SETTINGS));

        return new WoltlabThread(new ForumClient($http, $settings, static fn(): int => 1790000000), $settings);
    }

    /** @return list<array{string, string}> link text and address of the paragraphs that link */
    private static function links(ThreadDraft $draft): array
    {
        $links = [];
        foreach ($draft->paragraphs as $paragraph) {
            if ($paragraph->href !== null) {
                $links[] = [(string) $paragraph->linkText, $paragraph->href];
            }
        }

        return $links;
    }

    /** The address of "Im Lagezentrum ansehen", the last paragraph. */
    private static function pageLink(ThreadDraft $draft): ?string
    {
        return $draft->paragraphs[count($draft->paragraphs) - 1]->href;
    }

    /**
     * @param list<string> $lines
     * @return list<string> the lines that start with one of the labels
     */
    private static function starting(array $lines, string ...$labels): array
    {
        return array_values(array_filter($lines, static fn(string $line): bool => array_filter($labels, static fn(string $label): bool => str_starts_with($line, $label)) !== []));
    }

    /**
     * W of the catalogue, with changes; a value null removes the field.
     *
     * @param array<string, mixed> $change
     */
    private function w(array $change = [], string $page = self::PAGE): ActionSubject
    {
        return $this->subject('warnings', Scope::CH, $change + [
            'kind' => 'warning',
            'id' => 'meteoalarm:ch1',
            'title' => 'Schneefall · Gelb',
            'url' => self::W_LINK,
            'source' => 'MeteoAlarm',
            'regionIds' => [],
            'hazard' => ['key' => 'hazard.source', 'params' => ['text' => 'Schneefall']],
            'severity' => 'Moderate',
            'awareness' => 'yellow',
            'area' => 'Bregaglia',
            'onset' => '2026-12-19T17:00:00Z',
            'expires' => '2026-12-20T11:00:00Z',
            'sections' => [
                ['heading' => 'description', 'text' => self::W_CONTENT],
                ['heading' => 'advice', 'text' => self::W_ADVICE],
            ],
        ], $page);
    }

    /**
     * W1 of the catalogue X-WT, with changes.
     *
     * @param array<string, mixed> $change
     */
    private function w1(array $change = []): ActionSubject
    {
        return $this->subject('warnings', Scope::AT, $change + [
            'kind' => 'warning',
            'id' => 'geosphere:w1',
            'title' => 'Gewitterwarnung · Orange',
            'url' => 'https://warnungen.zamg.at/',
            'regionIds' => ['AT-9', 'AT-3'],
            'hazard' => ['key' => 'hazard.thunderstorm'],
            'severity' => 'Severe',
            'awareness' => 'orange',
            'area' => 'Wien, Niederösterreich',
            'onset' => '2026-09-28T10:00:00Z',
            'expires' => '2026-09-29T06:00:00Z',
            'sections' => [
                ['heading' => 'description', 'text' => 'Gewitter mit Hagel.'],
                ['heading' => 'advice', 'text' => 'Verlegen Sie Aktivitäten ins Haus.'],
            ],
        ]);
    }

    /**
     * E1 of the catalogue X-WT-10 with its number, with changes.
     *
     * @param array<string, mixed> $change
     */
    private function e1(array $change = [], Scope $scope = Scope::DE): ActionSubject
    {
        return $this->subject('itsecurity', $scope, $change + [
            'kind' => 'advisory',
            'id' => 'bsi-buergercert:2026-0815',
            'title' => 'Google Chrome: Mehrere Schwachstellen',
            'url' => self::E1_LINK,
            'source' => 'BSI / Bürger-CERT',
            'time' => '2026-12-18T08:15:00Z',
            'regionIds' => [],
            'summary' => self::E1_SUMMARY,
            'reference' => 'WID-TW-2026-0412',
            'level' => ['rank' => 3, 'label' => 'Kritikalität 3'],
            'category' => 'browser',
        ]);
    }

    /** @param array<string, mixed> $item */
    private function subject(string $layer, Scope $scope, array $item, string $page = self::PAGE): ActionSubject
    {
        $item = array_filter($item, static fn(mixed $value): bool => $value !== null);

        return new ActionSubject(LayerId::from($layer), $scope, Decoded::of($item), ['wsc_user_session' => self::SESSION], $page);
    }
}
