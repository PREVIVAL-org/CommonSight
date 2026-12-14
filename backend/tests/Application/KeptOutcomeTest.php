<?php

declare(strict_types=1);

namespace CommonSight\Tests\Application;

use CommonSight\Application\OutcomeArchive;
use CommonSight\Model\FeedStatus;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Layer\LayerTarget;
use CommonSight\Model\Snapshot;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\FakeClock;
use CommonSight\Tests\Support\FakeHttpClient;
use CommonSight\Tests\Support\Fixtures;
use CommonSight\Tests\Support\RefreshChain;
use PHPUnit\Framework\TestCase;

/**
 * One source of a layer down while the others answer: its last good items stay for a while, marked as kept, instead of
 * the layer losing them (the DWD map server stalled for half an hour on 2026-12-14, warnings DE fell from 226 to 9).
 */
final class KeptOutcomeTest extends TestCase
{
    private const NOW = '2026-09-28T12:00:00Z';

    private FakeHttpClient $http;
    private RefreshChain $chain;
    private LayerTarget $warnings;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respond('https://maps.dwd.de/', Fixtures::caseBody('dwd-warnings', 'de-cases.json'));
        $this->chain = new RefreshChain($this->http, new CollectingLogger(), new FakeClock(UtcInstant::fromIso(self::NOW)));
        $this->warnings = new LayerTarget(LayerId::from('warnings'), Scope::DE);
    }

    public function testAFailedSourceKeepsItsLastItemsWhileTheOthersAnswer(): void
    {
        $before = $this->dwdIds($this->refresh(0));
        self::assertNotSame([], $before);

        $this->http->respond('https://maps.dwd.de/', FailureKind::Timeout);
        $kept = $this->refresh(OutcomeArchive::KEEP_AFTER_FAILURE_SEC);

        self::assertSame($before, $this->dwdIds($kept), 'the items of the last success');
        self::assertSame(FeedStatus::Partial, $kept->status);
        self::assertContains('issue.sourceKept', $this->issueKeys($kept));
        self::assertNotContains('issue.sourceFailed', $this->issueKeys($kept));

        $gone = $this->refresh(OutcomeArchive::KEEP_AFTER_FAILURE_SEC + 60);
        self::assertSame([], $this->dwdIds($gone), 'four hours after the last success the failure shows');
        self::assertContains('issue.sourceFailed', $this->issueKeys($gone));
    }

    private function refresh(int $afterSec): Snapshot
    {
        $snapshot = $this->chain->refresh($this->warnings, UtcInstant::fromIso(self::NOW)->plusSeconds($afterSec))->snapshot;
        self::assertNotNull($snapshot);

        return $snapshot;
    }

    /** @return list<string> */
    private function dwdIds(Snapshot $snapshot): array
    {
        $ids = array_map(static fn($i): string => $i->common()->id, $snapshot->items);

        return array_values(array_filter($ids, static fn(string $id): bool => str_starts_with($id, 'dwd:')));
    }

    /** @return list<string> */
    private function issueKeys(Snapshot $snapshot): array
    {
        return array_map(static fn($m): string => $m->key, $snapshot->issues);
    }
}
