<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Paa;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Source\SourceRequest;

/**
 * Names the WFS request to the hourly dose rates of the PMS stations of the Polish Atomic Energy Agency (PAA): the
 * export layer, all means that ended in the last 24 hours (about 60 stations, 1,300 rows, 400 KB); the parser keeps the
 * newest per station. Not the map layer with one row per station: the server needs 40 to 70 s for it (2026-12-12),
 * for this filtered one well under a second.
 */
final class PaaRequest implements SourceRequest
{
    public const SOURCE_ID = 'paa';
    private const WINDOW_SEC = 86400;

    public function requestsFor(Scope $scope, UtcInstant $now): array
    {
        return [HttpRequest::withQuery('https://monitoring.paa.gov.pl/geoserver/ows', [
            'service' => 'WFS',
            'version' => '2.0.0',
            'request' => 'GetFeature',
            'typeNames' => 'paa:kcad_siec_pms_moc_dawki_eksport',
            'outputFormat' => 'application/json',
            'srsName' => 'EPSG:4326',
            'cql_filter' => sprintf("d_kon_pom > '%s'", $now->plusSeconds(-self::WINDOW_SEC)->toIso()),
        ], 'application/json', self::SOURCE_ID)];
    }
}
