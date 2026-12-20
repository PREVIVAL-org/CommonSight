<?php

declare(strict_types=1);

namespace CommonSight\Tests\Application;

use CommonSight\Application\SituationQuery;
use CommonSight\Domain\Schedule\StalenessPolicy;
use CommonSight\Domain\Status\AdvisorySituationView;
use CommonSight\Domain\Status\ConditionalResponse;
use CommonSight\Domain\Status\SituationView;
use CommonSight\Model\FeedStatus;
use CommonSight\Model\State\LayerState;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Tests\Support\Fixtures;
use CommonSight\Tests\Support\InMemorySnapshots;
use CommonSight\Tests\Support\InMemoryStates;
use CommonSight\Tests\Support\SnapshotContract;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Q-IT-17, E-08: the PREVCON level of IT security in the situation answer
 * (doc/testcases/Q-IT.testcases.md, test cases for change 8 to 3.11).
 */
final class SituationAdvisoryLevelTest extends TestCase
{
    private const NOW = '2026-12-20T10:00:00Z';
    private const CHECKED = '2026-12-20T09:58:00Z';
    private const DE_AND_AT = ['mobile' => 1, 'browser' => 2, 'computer' => 0, 'network' => 1, 'smarthome' => 0, 'payment' => 0, 'accounts' => 0, 'apps' => 0];

    private InMemoryStates $states;
    private InMemorySnapshots $snapshots;
    private SituationQuery $query;

    protected function setUp(): void
    {
        $this->states = new InMemoryStates();
        $this->snapshots = new InMemorySnapshots();
        $staleness = new StalenessPolicy();
        $this->query = new SituationQuery($this->states, $this->snapshots, new SituationView($staleness), new ConditionalResponse(), LayerId::from('warnings'), new AdvisorySituationView($staleness), LayerId::from('itsecurity'));
    }

    #[Group('Q-IT-17.AC01.TC01')]
    public function testQIT17AC01TC01TheHighestRankFourIsLevelFour(): void
    {
        $this->threeCountries();

        $block = $this->block();
        self::assertSame([4, 4, false], [$block['highest'], $block['level'], $block['incomplete']]);
    }

    /** @return iterable<string, array{?int, ?int, ?int, int}> highest of DE, highest of AT, expected highest, expected level */
    public static function ranks(): iterable
    {
        yield 'Q-IT-17.AC02.TC01 rank 3' => [3, null, 3, 3];
        yield 'Q-IT-17.AC02.TC02 rank 2' => [2, null, 2, 2];
        yield 'Q-IT-17.AC02.TC03 rank 1' => [1, null, 1, 1];
        yield 'Q-IT-17.AC02.TC04 the highest of two countries' => [2, 3, 3, 3];
        yield 'Q-IT-17.AC03.TC01 advisories without a level' => [null, null, null, 1];
    }

    #[Group('Q-IT-17.AC02.TC01')]
    #[Group('Q-IT-17.AC02.TC02')]
    #[Group('Q-IT-17.AC02.TC03')]
    #[Group('Q-IT-17.AC02.TC04')]
    #[Group('Q-IT-17.AC03.TC01')]
    #[DataProvider('ranks')]
    public function testQIT17TheLevelFollowsTheHighestRank(?int $de, ?int $at, ?int $highest, int $level): void
    {
        $this->advisories(Scope::DE, self::de($de));
        $this->advisories(Scope::AT, self::at($at));
        $this->advisories(Scope::CH, self::none());

        $block = $this->block();
        self::assertSame([4, $highest, $level], [$block['count'], $block['highest'], $block['level']]);
    }

    #[Group('Q-IT-17.AC03.TC02')]
    public function testQIT17AC03TC02WithoutAdvisoriesTheLevelIsOne(): void
    {
        $this->advisories(Scope::DE, self::none());
        $this->advisories(Scope::AT, self::none());
        $this->advisories(Scope::CH, self::none());

        $block = $this->block();
        self::assertSame([0, null, 1], [$block['count'], $block['highest'], $block['level']]);
    }

    /** @return iterable<string, array{?FeedStatus, string, int}> status of CH (null: no state), when it was checked, outdated after */
    public static function countriesThatDoNotCount(): iterable
    {
        yield 'Q-IT-17.AC04.TC01 no snapshot' => [null, self::CHECKED, 600];
        yield 'Q-IT-17.AC04.TC02 failed' => [FeedStatus::Error, self::CHECKED, 600];
        yield 'Q-IT-17.AC04.TC03 outdated' => [FeedStatus::Ok, '2026-12-20T08:00:00Z', 3600];
    }

    #[Group('Q-IT-17.AC04.TC01')]
    #[Group('Q-IT-17.AC04.TC02')]
    #[Group('Q-IT-17.AC04.TC03')]
    #[DataProvider('countriesThatDoNotCount')]
    public function testQIT17AC04TheLevelIsGivenWhileACountryDoesNotCount(?FeedStatus $status, string $checked, int $outdatedAfterSec): void
    {
        $this->advisories(Scope::DE, self::de(4));
        $this->advisories(Scope::AT, self::at(null));
        if ($status !== null) {
            $this->advisories(Scope::CH, self::none(), $status, $checked, $outdatedAfterSec);
        }

        $block = $this->block();
        self::assertSame([4, true], [$block['level'], $block['incomplete']]);
    }

    #[Group('Q-IT-17.AC04.TC04')]
    public function testQIT17AC04TC04WithoutTheCountryOfTheLevelTheOthersDecide(): void
    {
        $this->advisories(Scope::DE, self::de(4), FeedStatus::Error);
        $this->advisories(Scope::AT, self::at(null));
        $this->advisories(Scope::CH, self::none());

        $block = $this->block();
        self::assertSame([1, null, 1, true], [$block['count'], $block['highest'], $block['level'], $block['incomplete']]);
    }

    #[Group('Q-IT-17.AC05.TC01')]
    public function testQIT17AC05TC01WithoutAnyCountryTheLevelIsUnknown(): void
    {
        $block = $this->block();

        self::assertArrayHasKey('level', $block);
        self::assertSame([null, null, null, false], [$block['level'], $block['count'], $block['highest'], $block['incomplete']]);
    }

    #[Group('Q-IT-17.AC06.TC01')]
    public function testQIT17AC06TC01TheOtherFiguresStay(): void
    {
        $this->threeCountries();

        $block = $this->block();
        unset($block['level']);
        self::assertEquals(
            ['count' => 4, 'recent' => 3, 'highest' => 4, 'categories' => self::DE_AND_AT, 'newest' => '2026-12-19T09:00:00Z', 'incomplete' => false],
            $block,
        );
    }

    #[Group('Q-IT-17.AC06.TC02')]
    public function testQIT17AC06TC02TheCountriesAreTheSameWithAndWithoutTheAdvisories(): void
    {
        $this->warnings();
        $without = $this->answer()['countries'];

        $this->threeCountries();

        self::assertSame($without, $this->answer()['countries']);
    }

    #[Group('E-08.AC01.TC01')]
    public function testE08AC01TC01EveryCountryAndTheBlockCarryALevel(): void
    {
        $this->warnings();
        $this->threeCountries();

        $answer = $this->answer();
        $levels = [$answer['countries']['DE']['level'], $answer['countries']['AT']['level'], $answer['countries']['CH']['level'], $answer['itsecurity']['level']];
        self::assertSame([2, 1, 2, 4], $levels);
    }

    #[Group('E-08.AC01.TC02')]
    public function testE08AC01TC02UnknownLevelsAreNull(): void
    {
        $answer = $this->answer();

        foreach ([$answer['countries']['DE'], $answer['countries']['AT'], $answer['countries']['CH'], $answer['itsecurity']] as $part) {
            self::assertArrayHasKey('level', $part);
            self::assertNull($part['level']);
        }
    }

    #[Group('E-08.AC01.TC03')]
    public function testE08AC01TC03TheDescriptionOfTheAnswerRequiresTheLevels(): void
    {
        $schema = json_decode((string) file_get_contents(Fixtures::contractDir() . '/schema/situation.schema.json'), true);
        self::assertIsArray($schema);
        $integer = static fn(int $max): array => ['type' => 'integer', 'minimum' => 1, 'maximum' => $max];

        foreach (['countrySituation' => 5, 'itSecuritySituation' => 4] as $part => $max) {
            self::assertContains('level', $schema['$defs'][$part]['required'], $part);
            self::assertSame([$integer($max), ['type' => 'null']], $schema['$defs'][$part]['properties']['level']['oneOf'], $part);
        }
    }

    #[Group('E-08.AC01.TC04')]
    public function testE08AC01TC04TheAnswersFitTheirDescription(): void
    {
        // answer() checks each against the schema.
        $unknown = $this->answer();
        $this->threeCountries();
        $known = $this->answer();
        self::assertSame([null, 4], [$unknown['itsecurity']['level'], $known['itsecurity']['level']]);

        $without = $known;
        unset($without['itsecurity']['level']);
        self::assertNotNull(SnapshotContract::violations((string) json_encode($without), 'situation.schema.json'), 'a block without level');
        $five = $known;
        $five['itsecurity']['level'] = 5;
        self::assertNotNull(SnapshotContract::violations((string) json_encode($five), 'situation.schema.json'), 'a block with level 5');
    }

    /** DE with D1, D2, D3, AT with A1, CH without advisories: Q-IT-17.AC01.TC01. */
    private function threeCountries(): void
    {
        $this->advisories(Scope::DE, self::de(4));
        $this->advisories(Scope::AT, self::at(null));
        $this->advisories(Scope::CH, self::none());
    }

    /** Warnings as in the tests of the situation level: DE level 2, AT 1, CH 2. */
    private function warnings(): void
    {
        $this->store('warnings', Scope::DE, '{"stats":{"situation":{"level":2,"regionCount":16,"grades":{"orange":{"warnings":2,"regions":1}}}}}');
        $this->store('warnings', Scope::AT, '{"stats":{"situation":{"level":1,"regionCount":9,"grades":{}}}}');
        $this->store('warnings', Scope::CH, '{"stats":{"situation":{"level":2,"regionCount":26,"grades":{}}}}');
    }

    /** The overview of DE (D1, D2, D3) with this `highest`. */
    private static function de(?int $highest): string
    {
        return '{"count":3,"recent":2,"highest":' . json_encode($highest) . ',"categories":{"mobile":1,"browser":2,"computer":0,"network":0,"smarthome":0,"payment":0,"accounts":0,"apps":0},"newest":"2026-12-18T12:40:46Z"}';
    }

    /** The overview of AT (A1) with this `highest`. */
    private static function at(?int $highest): string
    {
        return '{"count":1,"recent":1,"highest":' . json_encode($highest) . ',"categories":{"mobile":0,"browser":0,"computer":0,"network":1,"smarthome":0,"payment":0,"accounts":0,"apps":0},"newest":"2026-12-19T09:00:00Z"}';
    }

    private static function none(): string
    {
        return '{"count":0,"recent":0,"highest":null,"categories":{"mobile":0,"browser":0,"computer":0,"network":0,"smarthome":0,"payment":0,"accounts":0,"apps":0},"newest":null}';
    }

    private function advisories(Scope $scope, string $overview, FeedStatus $status = FeedStatus::Ok, string $checked = self::CHECKED, int $outdatedAfterSec = 600): void
    {
        $this->store('itsecurity', $scope, '{"stats":{"overview":' . $overview . '}}', $status, $checked, $outdatedAfterSec);
    }

    private function store(string $layer, Scope $scope, string $json, FeedStatus $status = FeedStatus::Ok, string $checked = self::CHECKED, int $outdatedAfterSec = 600): void
    {
        $file = $this->snapshots->write(LayerId::from($layer), $scope, 'a1b2c3d4', $json);
        $at = UtcInstant::fromIso($checked);
        $this->states->write(new LayerState(LayerId::from($layer), $scope, 'a1b2c3d4', $file, $status, $at, $at, $at, 1, [], null, 0, null, 60, $at->plusSeconds(600), $at->plusSeconds($outdatedAfterSec)));
    }

    /** @return array<string, mixed> the answer of the endpoint, valid against its schema */
    private function answer(): array
    {
        $answer = $this->query->answer(UtcInstant::fromIso(self::NOW), null);
        SnapshotContract::assertJsonValid($answer->body, 'situation.schema.json');
        $data = json_decode($answer->body, true);
        self::assertIsArray($data);

        return $data;
    }

    /** @return array<string, mixed> */
    private function block(): array
    {
        return $this->answer()['itsecurity'];
    }
}
