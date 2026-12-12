<?php

declare(strict_types=1);

namespace CommonSight\Model\Notify;

use CommonSight\Model\Value\UtcInstant;

/**
 * A source that keeps failing in a scope, as the operator is told about it: since when it has been without success,
 * how often it failed in a row, the last cause, and when it was first reported.
 */
final readonly class Outage implements \JsonSerializable
{
    public function __construct(
        /** source and scope, e.g. "ehyd-AT" */
        public string $key,
        /** display name of the source, e.g. "eHYD" */
        public string $sourceName,
        public string $layer,
        /** last cause, e.g. "clientError: HTTP 404" */
        public string $reason,
        /** last success; null if the source never succeeded */
        public ?UtcInstant $since,
        public int $failures,
        public UtcInstant $reportedAt,
    ) {}

    /** The same outage as it is now, first reported earlier. */
    public function reportedEarlier(UtcInstant $reportedAt): self
    {
        return new self($this->key, $this->sourceName, $this->layer, $this->reason, $this->since, $this->failures, $reportedAt);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'key' => $this->key,
            'sourceName' => $this->sourceName,
            'layer' => $this->layer,
            'reason' => $this->reason,
            'since' => $this->since,
            'failures' => $this->failures,
            'reportedAt' => $this->reportedAt,
        ];
    }
}
