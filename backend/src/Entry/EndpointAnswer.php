<?php

declare(strict_types=1);

namespace CommonSight\Entry;

/** An answer of an endpoint: status code, headers and JSON body (null: none). */
final readonly class EndpointAnswer
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $body
     */
    public function __construct(public int $status, public array $headers = [], public ?array $body = null) {}
}
