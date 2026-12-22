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
 * items of the failed one for a while instead of none, and says so (LayerComposer). The latest result is read only by
 * the release that wrote it: after an update the source is due again (DueSourcePolicy). The last good one survives an
 * update (F-05): a source that fails around a deploy, or is still in its backoff when the new release starts, keeps
 * showing it instead of disappearing until it answers again (DWD on 2026-12-16).
 */
final class OutcomeArchive
{
    /** How long after its last success a failing source still shows that outcome. */
    public const KEEP_AFTER_FAILURE_SEC = 4 * 3600;
    /**
     * Shape of the stored data; raise it when it, SourceResult or the item classes in it change: the last good outcome
     * of an older release is read only with the same format. Data that do not fit are skipped, never shown.
     * 2: with the last good outcome and SourceResult::$kept.
     * 3: AdvisoryItem::$issuedIn and $affectedCountry (Q-IT-18, Q-IT-19); an advisory kept without them could not be
     * read by the layer.
     */
    private const FORMAT = 3;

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

    /** The latest result of this release, or null (also after an update). */
    public function load(SourcePlan $plan): ?SourceResult
    {
        return $this->read($plan)['result'] ?? null;
    }

    /**
     * For a source whose latest run failed, or that has not run in this release yet: its last good result, also of an
     * older release, if it is at most KEEP_AFTER_FAILURE_SEC old; otherwise null. Marked as kept (the layer reports the
     * source as unreachable) only when its latest run, in whichever release, failed; a source that simply has not run
     * since the update shows its last result as it is.
     */
    public function lastGood(SourcePlan $plan, UtcInstant $now): ?SourceResult
    {
        $data = $this->read($plan);
        $lastGood = $data['lastGood'] ?? null;
        $result = $data['result'] ?? null;
        if ($data === null || $lastGood === null || ($result !== null && !self::failed($result)) || $now->timestamp - $lastGood['at'] > self::KEEP_AFTER_FAILURE_SEC) {
            return null;
        }

        return $data['latestFailed'] ? $lastGood['result']->keptAfterFailure() : $lastGood['result'];
    }

    /** Failed, or succeeded without what the layer can use (empty where empty means failure). */
    private static function failed(SourceResult $result): bool
    {
        return $result->outcome === SourceState::Failed || ($result->outcome === SourceState::Succeeded && !$result->isUsable());
    }

    /**
     * The latest result only if this release wrote it; the last good one of any release with the same format, and
     * whether the latest run, in whichever release, failed.
     *
     * @return array{result: SourceResult|null, lastGood: array{result: SourceResult, at: int}|null, latestFailed: bool}|null
     */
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
        if (!is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            return null;
        }
        $latest = ($data['result'] ?? null) instanceof SourceResult ? $data['result'] : null;
        $lastGood = $data['lastGood'] ?? null;
        $valid = is_array($lastGood) && ($lastGood['result'] ?? null) instanceof SourceResult && is_int($lastGood['at'] ?? null);

        return [
            'result' => ($data['release'] ?? null) === $this->release ? $latest : null,
            'lastGood' => $valid ? ['result' => $lastGood['result'], 'at' => $lastGood['at']] : null,
            'latestFailed' => $latest === null || self::failed($latest),
        ];
    }
}
