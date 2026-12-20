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

/** L-D4: the situation level per country from the warnings snapshots; unknown, never 1, without a current one. */
final class SituationQueryTest extends TestCase
{
    private InMemoryStates $states;
    private InMemorySnapshots $snapshots;
    private SituationQuery $query;

    protected function setUp(): void
    {
        $this->states = new InMemoryStates();
        $this->snapshots = new InMemorySnapshots();
        $this->query = new SituationQuery($this->states, $this->snapshots, new SituationView(new StalenessPolicy()), new ConditionalResponse(), LayerId::from('warnings'), new AdvisorySituationView(new StalenessPolicy()), LayerId::from('itsecurity'));
    }

    public function testLevelPerCountryAndUnknownWithoutACurrentOne(): void
    {
        $this->store(Scope::DE, FeedStatus::Ok, '{"stats":{"situation":{"level":3,"regionCount":16,"grades":{"yellow":{"warnings":4,"regions":5}}}}}');
        $this->store(Scope::AT, FeedStatus::Error, '{"stats":{"situation":{"level":1,"regionCount":9,"grades":{}}}}');
        // A snapshot of an older release, without the situation.
        $this->store(Scope::CH, FeedStatus::Ok, '{"stats":{}}');

        $answer = $this->query->answer($this->at('12:01:00'), null);
        SnapshotContract::assertJsonValid($answer->body, 'situation.schema.json');
        $countries = json_decode($answer->body, true)['countries'];
        self::assertSame([3, 16], [$countries['DE']['level'], $countries['DE']['regionCount']]);
        self::assertSame(5, $countries['DE']['grades']['yellow']['regions']);
        self::assertSame([null, 'error', null], [$countries['AT']['level'], $countries['AT']['status'], $countries['AT']['grades']], 'a failed layer is no all-clear');
        self::assertNull($countries['CH']['level']);
        self::assertSame(304, $this->query->answer($this->at('12:01:30'), $answer->etag)->status);
        // The file of an unchanged version cannot be read for a moment: no 304 for the answer of a good read.
        $this->snapshots->files = [];
        self::assertSame(200, $this->query->answer($this->at('12:01:40'), $answer->etag)->status);
    }

    public function testUnknownWithoutSnapshotAndWhenStale(): void
    {
        $this->store(Scope::DE, FeedStatus::Ok, '{"stats":{"situation":{"level":2,"regionCount":16,"grades":{}}}}');

        $answer = $this->query->answer($this->at('12:01:00'), null);
        SnapshotContract::assertJsonValid($answer->body, 'situation.schema.json');
        self::assertStringContainsString('"grades":{}', $answer->body, 'empty grades stay an object');
        $now = json_decode($answer->body, true)['countries'];
        self::assertSame([2, null], [$now['DE']['level'], $now['AT']['level']]);
        self::assertSame('pending', $now['AT']['status']);
        $late = json_decode($this->query->answer($this->at('14:00:00'), null)->body, true)['countries'];
        self::assertSame([null, true, false], [$late['DE']['level'], $late['DE']['stale'], $late['DE']['incomplete']], 'no success since long');
    }

    /** One of two sources is late: the level of the other stays, marked incomplete. */
    public function testALayerWithALateSourceKeepsItsLevelMarkedIncomplete(): void
    {
        $this->store(Scope::CH, FeedStatus::Ok, '{"stats":{"situation":{"level":2,"regionCount":26,"grades":{"orange":{"warnings":4,"regions":3}}}}}', outdatedAfterSec: 7200);
        $this->store(Scope::DE, FeedStatus::Partial, '{"stats":{"situation":{"level":1,"regionCount":16,"grades":{}}}}');
        $this->store(Scope::AT, FeedStatus::Ok, '{"stats":{"situation":{"level":1,"regionCount":9,"grades":{}}}}');

        $fresh = json_decode($this->query->answer($this->at('12:01:00'), null)->body, true)['countries'];
        self::assertSame([false, true, false], [$fresh['CH']['incomplete'], $fresh['DE']['incomplete'], $fresh['AT']['incomplete']], 'partial counts as incomplete');
        $answer = $this->query->answer($this->at('12:30:00'), null);
        SnapshotContract::assertJsonValid($answer->body, 'situation.schema.json');
        $late = json_decode($answer->body, true)['countries']['CH'];
        self::assertSame([2, true, true, 4], [$late['level'], $late['stale'], $late['incomplete'], $late['grades']['orange']['warnings']], 'stale, not outdated');
        $outdated = json_decode($this->query->answer($this->at('14:00:01'), null)->body, true)['countries']['CH'];
        self::assertSame([null, null, false], [$outdated['level'], $outdated['grades'], $outdated['incomplete']], 'no source is current any more');
    }

    /** @return iterable<string, array{int}> */
    public static function levels(): iterable
    {
        yield 'Q-IT-01.AC02.TC01 no warnings' => [1];
        yield 'Q-IT-01.AC02.TC02 with warnings' => [3];
    }

    /** Q-IT-01: advisories of the layer itsecurity do not change the situation level. */
    #[Group('Q-IT-01.AC02.TC01')]
    #[Group('Q-IT-01.AC02.TC02')]
    #[DataProvider('levels')]
    public function testAdvisoriesDoNotChangeTheLevel(int $level): void
    {
        $this->store(Scope::DE, FeedStatus::Ok, '{"stats":{"situation":{"level":' . $level . ',"regionCount":16,"grades":{}}}}');
        $without = json_decode($this->query->answer($this->at('12:01:00'), null)->body, true)['countries']['DE'];

        $advisories = '{"stats":{},"items":['
            . '{"kind":"advisory","id":"https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html","title":"Version 1.0: Microsoft Internet Information Services (IIS) - Neue Schwachstelle wird aktiv ausgenutzt","url":"https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html","source":"BSI","time":"2026-12-11T11:25:00Z","regionIds":[],"regionMatch":"none"},'
            . '{"kind":"advisory","id":"WID-TW-2026-0413","title":"DrayTek Vigor: Mehrere Schwachstellen","url":"https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=ebc4a292-5318-41ee-b336-31c5a5bb0e68","source":"BSI Bürger-CERT","time":"2026-12-18T12:40:46Z","regionIds":[],"regionMatch":"none","reference":"WID-TW-2026-0413"}]}';
        $this->store(Scope::DE, FeedStatus::Ok, $advisories, layer: 'itsecurity');
        $with = json_decode($this->query->answer($this->at('12:01:00'), null)->body, true)['countries']['DE'];

        self::assertSame($level, $with['level']);
        self::assertSame($without, $with);
    }

    private function store(Scope $scope, FeedStatus $status, string $json, int $outdatedAfterSec = 600, string $layer = 'warnings'): void
    {
        $file = $this->snapshots->write(LayerId::from($layer), $scope, 'a1b2c3d4', $json);
        $at = $this->at('12:00:00');
        $this->states->write(new LayerState(LayerId::from($layer), $scope, 'a1b2c3d4', $file, $status, $at, $at, $at, 1, [], null, 0, null, 60, $at->plusSeconds(600), $at->plusSeconds($outdatedAfterSec)));
    }

    private function at(string $time): UtcInstant
    {
        return UtcInstant::fromIso('2026-10-28T' . $time . 'Z');
    }
}
