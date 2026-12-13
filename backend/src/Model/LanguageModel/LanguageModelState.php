<?php

declare(strict_types=1);

namespace CommonSight\Model\LanguageModel;

use CommonSight\Model\Value\UtcInstant;

/**
 * What the core keeps about the language model (state/language-model.json): the requests of the UTC day for the limit
 * (F-22), and its last success and failures in a row for the notification (F-23).
 */
final readonly class LanguageModelState implements \JsonSerializable
{
    public function __construct(
        /** UTC day of the counted requests, e.g. "2026-12-13" */
        public ?string $day = null,
        public int $requests = 0,
        public ?UtcInstant $lastSuccessAt = null,
        public int $consecutiveFailures = 0,
        public ?string $lastFailure = null,
    ) {}

    /** The requests sent on the UTC day of $now. */
    public function requestsOn(UtcInstant $now): int
    {
        return $this->day === self::day($now) ? $this->requests : 0;
    }

    /** One more request sent at $now. */
    public function counted(UtcInstant $now): self
    {
        return new self(self::day($now), $this->requestsOn($now) + 1, $this->lastSuccessAt, $this->consecutiveFailures, $this->lastFailure);
    }

    public function succeeded(UtcInstant $now): self
    {
        return new self($this->day, $this->requests, $now, 0, null);
    }

    public function failed(string $cause): self
    {
        return new self($this->day, $this->requests, $this->lastSuccessAt, $this->consecutiveFailures + 1, $cause);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'day' => $this->day,
            'requests' => $this->requests,
            'lastSuccessAt' => $this->lastSuccessAt,
            'consecutiveFailures' => $this->consecutiveFailures,
            'lastFailure' => $this->lastFailure,
        ];
    }

    private static function day(UtcInstant $now): string
    {
        return substr($now->toIso(), 0, 10);
    }
}
