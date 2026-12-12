<?php

declare(strict_types=1);

namespace CommonSight\Domain\Notify;

use CommonSight\Domain\Schedule\SourcePlan;
use CommonSight\Model\Notify\Outage;
use CommonSight\Model\State\SourceHealth;
use CommonSight\Model\Value\UtcInstant;

/**
 * Decides when a failing source is worth a mail (Architecture 12.3): not on a failed call, but when the source has been
 * without success for long. An error that does not pass by itself (HTTP 404, unreadable answer, format change) counts
 * sooner than one that often does (timeout, HTTP 5xx), so a provider with a shaky server does not write every day.
 */
final readonly class OutagePolicy
{
    /** Causes that often pass by themselves: the kinds of HTTP failures a retry helps with, and a run that crashed. */
    private const TRANSIENT = ['timeout', 'network', 'serverError', 'rateLimited', 'budgetExhausted', 'crashed'];
    /** One failed call says little: sources with a long interval would be reported at once. */
    private const MIN_FAILURES = 2;
    /** A source that never succeeded has no time of its last success; it counts after this many failures. */
    private const MIN_FAILURES_WITHOUT_SUCCESS = 3;

    public function __construct(private int $permanentAfterSec, private int $transientAfterSec) {}

    /**
     * @param bool $reported the operator was already told about this outage: it goes on until the source succeeds, also
     *     when its error changes to a kind with a longer threshold (HTTP 404, then timeouts)
     * @return Outage|null null while the source works, is switched off or has not failed for long enough
     */
    public function outage(SourcePlan $plan, ?SourceHealth $health, UtcInstant $now, bool $reported = false): ?Outage
    {
        if ($health === null || $health->lastFailure === null || $health->consecutiveFailures < self::MIN_FAILURES) {
            return null;
        }
        if (!$reported && !$this->longEnough($plan, $health, $health->lastFailure, $now)) {
            return null;
        }
        $description = $plan->source->description;

        return new Outage($plan->key(), $description->name, $description->layer, $health->lastFailure, $health->lastSuccessAt, $health->consecutiveFailures, $now);
    }

    private function longEnough(SourcePlan $plan, SourceHealth $health, string $reason, UtcInstant $now): bool
    {
        if ($health->lastSuccessAt === null) {
            return $health->consecutiveFailures >= self::MIN_FAILURES_WITHOUT_SUCCESS;
        }
        $threshold = $this->passesByItself($reason) ? $this->transientAfterSec : $this->permanentAfterSec;

        // The time of the first failure is not kept. Until one interval after its last success the source was not even
        // due, so only the time after that counts: a source fetched every few hours is not reported with its first retry.
        return $now->secondsSince($health->lastSuccessAt) >= $plan->intervalSec + $threshold;
    }

    /**
     * Every part of the cause starts with its kind, e.g. "clientError: HTTP 404"; a source with several requests joins
     * their causes with "; ". One cause that does not pass by itself is enough for the shorter threshold.
     */
    private function passesByItself(string $reason): bool
    {
        foreach (explode('; ', $reason) as $part) {
            if (!in_array(explode(':', $part, 2)[0], self::TRANSIENT, true)) {
                return false;
            }
        }

        return true;
    }
}
