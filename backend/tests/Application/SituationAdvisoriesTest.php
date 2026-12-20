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
use CommonSight\Tests\Support\InMemorySnapshots;
use CommonSight\Tests\Support\InMemoryStates;
use CommonSight\Tests\Support\SnapshotContract;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** Q-IT-15: the block of the situation answer on IT security, over the advisories of all countries together. */
final class SituationAdvisoriesTest extends TestCase
{
    private const NOW = '2026-12-20T10:00:00Z';
    private const CHECKED = '2026-12-20T09:58:00Z';
    /** D1, D2, D3 of the test cases. */
    private const DE = '{"count":3,"recent":2,"highest":4,"categories":{"mobile":1,"browser":2,"computer":0,"network":0,"smarthome":0,"payment":0,"accounts":0,"apps":0},"newest":"2026-12-18T12:40:46Z"}';
    /** A1 of the test cases. */
    private const AT = '{"count":1,"recent":1,"highest":null,"categories":{"mobile":0,"browser":0,"computer":0,"network":1,"smarthome":0,"payment":0,"accounts":0,"apps":0},"newest":"2026-12-19T09:00:00Z"}';
    private const NONE = '{"count":0,"recent":0,"highest":null,"categories":{"mobile":0,"browser":0,"computer":0,"network":0,"smarthome":0,"payment":0,"accounts":0,"apps":0},"newest":null}';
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

    #[Group('Q-IT-15.AC01.TC01')]
    public function testTheAdvisoriesOfTheThreeCountriesTogether(): void
    {
        $this->advisories(Scope::DE, self::DE);
        $this->advisories(Scope::AT, self::AT);
        $this->advisories(Scope::CH, self::NONE);

        self::assertSame(
            ['count' => 4, 'recent' => 3, 'highest' => 4, 'categories' => self::DE_AND_AT, 'newest' => '2026-12-19T09:00:00Z', 'incomplete' => false],
            $this->figures(),
        );
    }

    /** @return iterable<string, array{?FeedStatus, string, int}> status of CH (null: no state), when it was checked, outdated after */
    public static function countriesThatDoNotCount(): iterable
    {
        yield 'Q-IT-15.AC02.TC01 no snapshot' => [null, self::CHECKED, 600];
        yield 'Q-IT-15.AC02.TC02 failed' => [FeedStatus::Error, self::CHECKED, 600];
        yield 'Q-IT-15.AC02.TC03 outdated' => [FeedStatus::Ok, '2026-12-20T08:00:00Z', 3600];
    }

    #[Group('Q-IT-15.AC02.TC01')]
    #[Group('Q-IT-15.AC02.TC02')]
    #[Group('Q-IT-15.AC02.TC03')]
    #[DataProvider('countriesThatDoNotCount')]
    public function testACountryThatDoesNotCountMarksTheBlockIncomplete(?FeedStatus $status, string $checked, int $outdatedAfterSec): void
    {
        $this->advisories(Scope::DE, self::DE);
        $this->advisories(Scope::AT, self::AT);
        if ($status !== null) {
            // Its advisories must not count: were they counted, the figures would be higher.
            $this->advisories(Scope::CH, self::DE, $status, $checked, $outdatedAfterSec);
        }

        $block = $this->block();
        self::assertSame([4, 3, 4, true], [$block['count'], $block['recent'], $block['highest'], $block['incomplete']]);
    }

    #[Group('Q-IT-15.AC03.TC01')]
    public function testAPartialCountryCountsAndMarksTheBlockIncomplete(): void
    {
        $this->advisories(Scope::DE, self::DE, FeedStatus::Partial);
        $this->advisories(Scope::AT, self::AT);
        $this->advisories(Scope::CH, self::NONE);

        $block = $this->block();
        self::assertSame([4, 3, 4, true], [$block['count'], $block['recent'], $block['highest'], $block['incomplete']]);
    }

    #[Group('Q-IT-15.AC03.TC02')]
    public function testACountryWithALateSourceCountsAndMarksTheBlockIncomplete(): void
    {
        // Stale 10 minutes after the check, outdated only after two hours.
        $this->advisories(Scope::DE, self::DE, FeedStatus::Ok, '2026-12-20T09:40:00Z', 7200);
        $this->advisories(Scope::AT, self::AT);
        $this->advisories(Scope::CH, self::NONE);

        $block = $this->block();
        self::assertSame([4, true], [$block['count'], $block['incomplete']]);
    }

    #[Group('Q-IT-15.AC04.TC01')]
    public function testWithoutAnyCountryTheFiguresAreUnknown(): void
    {
        self::assertSame(
            ['count' => null, 'recent' => null, 'highest' => null, 'categories' => null, 'newest' => null, 'incomplete' => false],
            $this->figures(),
        );
    }

    #[Group('Q-IT-15.AC05.TC01')]
    public function testTheCountriesAreTheSameWithAndWithoutTheAdvisories(): void
    {
        $this->store('warnings', Scope::DE, '{"stats":{"situation":{"level":3,"regionCount":16,"grades":{"red":{"warnings":2,"regions":1}}}}}');
        $this->store('warnings', Scope::AT, '{"stats":{"situation":{"level":1,"regionCount":9,"grades":{}}}}');
        $this->store('warnings', Scope::CH, '{"stats":{"situation":{"level":2,"regionCount":26,"grades":{}}}}');
        $without = $this->answer()['countries'];

        $this->advisories(Scope::DE, self::DE);
        $this->advisories(Scope::AT, self::AT);
        $this->advisories(Scope::CH, self::NONE);
        $with = $this->answer();

        self::assertSame($without, $with['countries']);
        self::assertSame(4, $with['itsecurity']['count']);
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

    /** @return array<string, mixed> the figures of Q-IT-15, without the level that Q-IT-17 added to the block */
    private function figures(): array
    {
        $block = $this->block();
        unset($block['level']);

        return $block;
    }

    /** @return array<string, mixed> */
    private function block(): array
    {
        return $this->answer()['itsecurity'];
    }
}
