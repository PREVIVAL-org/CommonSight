<?php

declare(strict_types=1);

namespace CommonSight\Tests\Application;

use CommonSight\Application\OutcomeArchive;
use CommonSight\Domain\Schedule\SourcePlan;
use CommonSight\Domain\Source\RegisteredSource;
use CommonSight\Domain\Source\SourceResult;
use CommonSight\Domain\Source\SourceState;
use CommonSight\Model\Assessment;
use CommonSight\Model\Item\CatalogTerm;
use CommonSight\Model\Item\ItemCommon;
use CommonSight\Model\Item\MeasurementItem;
use CommonSight\Model\Msg;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Plugin\Attribution;
use CommonSight\Sdk\Plugin\SourceDescription;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourceSchedule;
use CommonSight\Sdk\Source\ParseStatistics;
use CommonSight\Sdk\Source\SourceExpectations;
use CommonSight\Tests\Support\InMemoryOutcomes;
use PHPUnit\Framework\TestCase;

/**
 * Concept "sources as plugins", 6: the latest outcome of a source is kept for its layer, readable by its release only;
 * its last good outcome also survives an update (F-05).
 */
final class OutcomeArchiveTest extends TestCase
{
    public function testKeepsTheOutcomeForTheSameReleaseOnly(): void
    {
        $store = new InMemoryOutcomes();
        $plan = $this->plan();
        $item = $this->item();
        (new OutcomeArchive($store, 'r1'))->save($plan, $this->success([$item]), $this->at(0));

        $loaded = (new OutcomeArchive($store, 'r1'))->load($plan);
        self::assertNotNull($loaded);
        self::assertSame(SourceState::Succeeded, $loaded->outcome);
        self::assertEquals([$item], $loaded->items);
        self::assertFalse($loaded->kept);
        self::assertNull((new OutcomeArchive($store, 'r2'))->load($plan), 'written by another release');

        $store->outcomes['demo-DE'] = 'O:8:"stdClass":0:{}';
        self::assertNull((new OutcomeArchive($store, 'r1'))->load($plan), 'not an outcome');
        $store->outcomes['demo-DE'] = serialize(['release' => 'r1', 'result' => $this->success([$item])]);
        self::assertNull((new OutcomeArchive($store, 'r1'))->load($plan), 'written in an older format by the same release');
        $store->outcomes['demo-DE'] = 'broken';
        self::assertNull((new OutcomeArchive($store, 'r1'))->load($plan), 'unreadable');
    }

    public function testAFailureShowsTheLastGoodOutcomeForFourHours(): void
    {
        $archive = new OutcomeArchive(new InMemoryOutcomes(), 'r1');
        $plan = $this->plan();
        $archive->save($plan, $this->success([$this->item()]), $this->at(0));
        $archive->save($plan, SourceResult::failure($plan->source->description, 'timeout: no answer'), $this->at(600));
        $archive->save($plan, SourceResult::failure($plan->source->description, 'timeout: no answer'), $this->at(1200));

        $kept = $archive->lastGood($plan, $this->at(OutcomeArchive::KEEP_AFTER_FAILURE_SEC));
        self::assertNotNull($kept);
        self::assertSame([SourceState::Succeeded, true, 1], [$kept->outcome, $kept->kept, count($kept->items)], 'counted from the last success, not from the failures');

        self::assertNull($archive->lastGood($plan, $this->at(OutcomeArchive::KEEP_AFTER_FAILURE_SEC + 1)), 'after four hours the failure shows');
        self::assertSame(SourceState::Failed, $archive->load($plan)?->outcome, 'the latest result stays the failure');
    }

    public function testNothingIsKeptForADisabledSourceOrWithoutAnEarlierSuccess(): void
    {
        $archive = new OutcomeArchive(new InMemoryOutcomes(), 'r1');
        $plan = $this->plan();
        $archive->save($plan, SourceResult::failure($plan->source->description, 'timeout'), $this->at(0));
        self::assertNull($archive->lastGood($plan, $this->at(0)), 'no success yet');

        $archive->save($plan, $this->success([$this->item()]), $this->at(60));
        $archive->save($plan, SourceResult::disabled($plan->source->description), $this->at(120));
        $archive->save($plan, SourceResult::failure($plan->source->description, 'timeout'), $this->at(180));
        self::assertNull($archive->lastGood($plan, $this->at(180)), 'switching off forgets the last good outcome');
    }

    public function testAnEmptyOutcomeWhereEmptyMeansFailureIsNoLastGood(): void
    {
        $archive = new OutcomeArchive(new InMemoryOutcomes(), 'r1');
        $plan = $this->plan();
        $archive->save($plan, $this->success([$this->item()]), $this->at(0));
        $archive->save($plan, $this->success([]), $this->at(60));
        $empty = $archive->lastGood($plan, $this->at(60));
        self::assertSame([true, 1], [$empty?->kept, count($empty->items ?? [])], 'the empty answer itself counts as failure');

        $archive->save($plan, SourceResult::failure($plan->source->description, 'timeout'), $this->at(120));
        $kept = $archive->lastGood($plan, $this->at(120));
        self::assertSame([true, 1], [$kept?->kept, count($kept->items ?? [])], 'the measurements before the empty answer');
    }

    public function testASuccessAfterTheFailureIsShownAsSuch(): void
    {
        $archive = new OutcomeArchive(new InMemoryOutcomes(), 'r1');
        $plan = $this->plan();
        $archive->save($plan, $this->success([$this->item()]), $this->at(0));
        $archive->save($plan, SourceResult::failure($plan->source->description, 'timeout'), $this->at(60));
        $archive->save($plan, $this->success([$this->item(), $this->item('m:2')]), $this->at(120));

        $loaded = $archive->load($plan);
        self::assertSame([false, 2], [$loaded?->kept, count($loaded->items ?? [])]);
        self::assertNull($archive->lastGood($plan, $this->at(120)), 'nothing to stand in for');
    }

    public function testTheLastGoodOutcomeSurvivesAnUpdate(): void
    {
        $store = new InMemoryOutcomes();
        $plan = $this->plan();
        $old = new OutcomeArchive($store, 'r1');
        $old->save($plan, $this->success([$this->item()]), $this->at(0));
        $new = new OutcomeArchive($store, 'r2');

        $pending = $new->lastGood($plan, $this->at(60));
        self::assertSame([false, 1], [$pending?->kept, count($pending->items ?? [])], 'not run in the new release yet, its last run fine: shown as it is, not as unreachable');
        self::assertNull($new->load($plan), 'the latest result stays with its release');

        $old->save($plan, SourceResult::failure($plan->source->description, 'timeout'), $this->at(120));
        $failedBefore = $new->lastGood($plan, $this->at(180));
        self::assertSame([true, 1], [$failedBefore?->kept, count($failedBefore->items ?? [])], 'failed just before the update, still in its backoff: kept, reported as unreachable');

        $new->save($plan, SourceResult::failure($plan->source->description, 'timeout'), $this->at(240));
        $failedAfter = $new->lastGood($plan, $this->at(300));
        self::assertSame([true, 1], [$failedAfter?->kept, count($failedAfter->items ?? [])], 'the first run of the new release fails too');
        self::assertNull($new->lastGood($plan, $this->at(OutcomeArchive::KEEP_AFTER_FAILURE_SEC + 1)), 'still four hours from the last success');

        $new->save($plan, $this->success([$this->item(), $this->item('m:2')]), $this->at(360));
        self::assertNull($new->lastGood($plan, $this->at(360)), 'answered again: nothing to stand in for');
    }

    public function testALastGoodOutcomeOfAnotherFormatIsSkipped(): void
    {
        $store = new InMemoryOutcomes();
        $plan = $this->plan();
        $store->outcomes['demo-DE'] = serialize(['format' => 1, 'release' => 'r1', 'result' => $this->success([$this->item()]), 'lastGood' => ['result' => $this->success([$this->item()]), 'at' => $this->at(0)->timestamp]]);

        self::assertNull((new OutcomeArchive($store, 'r2'))->lastGood($plan, $this->at(60)));
    }

    /** @param list<MeasurementItem> $items */
    private function success(array $items): SourceResult
    {
        return SourceResult::success($this->plan()->source->description, $items, [], new ParseStatistics(count($items), 0, 0), null);
    }

    private function item(string $id = 'm:1'): MeasurementItem
    {
        return new MeasurementItem(new ItemCommon($id, 'Station', 'https://example.org/'), new CatalogTerm('waterLevel'), 1.5, 'm', new Msg('reference.gaugeZero'), Assessment::byLayer());
    }

    private function at(int $seconds): UtcInstant
    {
        return UtcInstant::fromTimestamp(1_797_235_200 + $seconds);
    }

    private function plan(): SourcePlan
    {
        $description = new SourceDescription(
            id: 'demo',
            name: 'Demo',
            attribution: new Attribution('Demo', 'https://example.org/'),
            layer: 'water',
            scopes: [Scope::DE],
            schedule: new SourceSchedule(600),
            expectations: SourceExpectations::measurements(),
        );

        return new SourcePlan(new RegisteredSource($description, static fn(): SourcePlugin => throw new \LogicException('not needed')), Scope::DE, 'heavy', 600);
    }
}
