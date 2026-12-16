<?php

declare(strict_types=1);

namespace CommonSight\Application;

/** The answer of the action endpoint (X-03 to X-08): status code and JSON body. */
final readonly class ActionAnswer
{
    /** @param array<string, mixed>|null $body */
    public function __construct(public int $status, public ?array $body) {}

    /** @param array<string, mixed>|null $body */
    public static function of(int $status, ?array $body = null): self
    {
        return new self($status, $body);
    }
}
