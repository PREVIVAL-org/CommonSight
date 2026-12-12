<?php

declare(strict_types=1);

namespace CommonSight\Plugin\NazNadam;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Source\SourceRequest;
use CommonSight\Sdk\Station\StationDirectory;

/**
 * Names one request per NADAM probe: the page fragment with its hourly means of the last days, as the page
 * "Zeitverläufe" of the NAZ loads it (small static files); the key carries the station code to the parser.
 */
final class NazNadamRequest implements SourceRequest
{
    public const SOURCE_ID = 'naz-nadam';
    private const URL = 'https://www.naz.ch/shared/HOUR/%s_de.html';

    public function __construct(private readonly StationDirectory $stations) {}

    public function requestsFor(Scope $scope, UtcInstant $now): array
    {
        return array_map(
            static fn(string $id): HttpRequest => new HttpRequest(sprintf(self::URL, rawurlencode($id)), 'text/html', self::SOURCE_ID, $id),
            $this->stations->ids(),
        );
    }
}
