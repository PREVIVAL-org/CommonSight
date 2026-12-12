<?php

declare(strict_types=1);

namespace CommonSight\Model\Notify;

use CommonSight\Model\Value\UtcInstant;

/** What the operator was last told (state/notify.json): the outages reported and not yet resolved, and when the last mail went out. */
final readonly class NotifyState implements \JsonSerializable
{
    /** @param array<string, Outage> $outages by key */
    public function __construct(public array $outages = [], public ?UtcInstant $mailedAt = null) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['mailedAt' => $this->mailedAt, 'outages' => array_values($this->outages)];
    }
}
