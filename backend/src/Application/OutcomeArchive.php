<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Domain\Schedule\SourcePlan;
use CommonSight\Domain\Source\SourceResult;
use CommonSight\Domain\Source\SourceState;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\OutcomeStore;

/**
 * Keeps the latest result of each source in each scope for the assembly of its layer (concept: sources as plugins, 6),
 * and its last good one: when a run fails while the other sources of the layer succeed, the layer shows the last good
 * items of the failed one for a while instead of none, and says so (LayerComposer). Only the release that wrote a
 * result reads it again: after an update the classes may differ, and the source is due at once anyway
 * (DueSourcePolicy).
 */
final class OutcomeArchive
{
    /** How long after its last success a failing source still shows that outcome. */
    public const KEEP_AFTER_FAILURE_SEC = 4 * 3600;
    /**
     * Shape of the stored data; raised when it or SourceResult changes, for a fetcher that keeps its folder (and so its
     * release) across updates, e.g. run from a checkout. 2: with the last good outcome and SourceResult::$kept.
     */
    private const FORMAT = 2;

    public function __construct(private readonly OutcomeStore $store, private readonly string $release) {}

    public function save(SourcePlan $plan, SourceResult $result, UtcInstant $now): void
    {
        $lastGood = match (true) {
            $result->isUsable() => ['result' => $result, 'at' => $now->timestamp],
            // A failure keeps the last good outcome; a disabled or unconfigured source shows nothing.
            self::failed($result) => $this->read($plan)['lastGood'] ?? null,
            default => null,
        };
        $this->store->write($plan->key(), serialize(['format' => self::FORMAT, 'release' => $this->release, 'result' => $result, 'lastGood' => $lastGood]));
    }

    /** The latest result of this release, or null. */
    public function load(SourcePlan $plan): ?SourceResult
    {
        return $this->read($plan)['result'] ?? null;
    }

    /**
     * For a source whose latest run failed: its last good result, marked as kept, if it is at most
     * KEEP_AFTER_FAILURE_SEC old; otherwise null.
     */
    public function lastGood(SourcePlan $plan, UtcInstant $now): ?SourceResult
    {
        $data = $this->read($plan);
        $lastGood = $data['lastGood'] ?? null;
        if ($data === null || !self::failed($data['result']) || $lastGood === null || $now->timestamp - $lastGood['at'] > self::KEEP_AFTER_FAILURE_SEC) {
            return null;
        }

        return $lastGood['result']->keptAfterFailure();
    }

    /** Failed, or succeeded without what the layer can use (empty where empty means failure). */
    private static function failed(SourceResult $result): bool
    {
        return $result->outcome === SourceState::Failed || ($result->outcome === SourceState::Succeeded && !$result->isUsable());
    }

    /** @return array{result: SourceResult, lastGood: array{result: SourceResult, at: int}|null}|null */
    private function read(SourcePlan $plan): ?array
    {
        $encoded = $this->store->read($plan->key());
        if ($encoded === null) {
            return null;
        }
        try {
            $data = @unserialize($encoded);
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($data) || ($data['format'] ?? null) !== self::FORMAT || ($data['release'] ?? null) !== $this->release || !($data['result'] ?? null) instanceof SourceResult) {
            return null;
        }
        $lastGood = $data['lastGood'] ?? null;
        $valid = is_array($lastGood) && ($lastGood['result'] ?? null) instanceof SourceResult && is_int($lastGood['at'] ?? null);

        return ['result' => $data['result'], 'lastGood' => $valid ? ['result' => $lastGood['result'], 'at' => $lastGood['at']] : null];
    }
}
