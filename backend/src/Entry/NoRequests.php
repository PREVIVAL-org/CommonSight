<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Http\HttpFailure;
use CommonSight\Model\Http\HttpRequest;
use CommonSight\Port\HttpClient;

/** An HTTP client that sends nothing: for checking the settings of integrations without contacting their systems. */
final class NoRequests implements HttpClient
{
    public function fetchAll(array $requests): array
    {
        return array_map(static fn(HttpRequest $r): HttpFailure => new HttpFailure($r, FailureKind::Network, 'no requests during the check'), $requests);
    }
}
