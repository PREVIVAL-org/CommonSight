<?php

declare(strict_types=1);

namespace CommonSight\Domain\Notify;

use CommonSight\Model\Notify\NotifyState;
use CommonSight\Model\Notify\Outage;
use CommonSight\Model\Value\UtcInstant;

/**
 * The outages of now against what the operator was last told: which are new, which go on, which are resolved. A mail
 * is due when something changed, or as a reminder while outages go on.
 */
final readonly class OutageDigest
{
    /**
     * @param list<Outage> $new
     * @param list<Outage> $ongoing as they are now, with the time they were first reported
     * @param list<Outage> $resolved as they were reported
     */
    private function __construct(public array $new, public array $ongoing, public array $resolved, private ?UtcInstant $mailedAt) {}

    /** @param array<string, Outage> $current by key */
    public static function compare(array $current, NotifyState $previous): self
    {
        $new = $ongoing = [];
        foreach ($current as $key => $outage) {
            $reported = $previous->outages[$key] ?? null;
            if ($reported === null) {
                $new[] = $outage;
            } else {
                $ongoing[] = $outage->reportedEarlier($reported->reportedAt);
            }
        }

        return new self($new, $ongoing, array_values(array_diff_key($previous->outages, $current)), $previous->mailedAt);
    }

    public function hasChanges(): bool
    {
        return $this->new !== [] || $this->resolved !== [];
    }

    public function mailDue(UtcInstant $now, int $reminderSec): bool
    {
        if ($this->hasChanges()) {
            return true;
        }

        return $this->ongoing !== [] && ($this->mailedAt === null || $now->secondsSince($this->mailedAt) >= $reminderSec);
    }

    /** What the operator knows once the mail of this digest went out. */
    public function stateAfterMail(UtcInstant $now): NotifyState
    {
        $outages = [];
        foreach ([...$this->ongoing, ...$this->new] as $outage) {
            $outages[$outage->key] = $outage;
        }

        return new NotifyState($outages, $now);
    }
}
