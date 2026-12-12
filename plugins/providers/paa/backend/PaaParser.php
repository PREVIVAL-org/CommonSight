<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Paa;

use CommonSight\Model\Decoded;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Value\Coordinate;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\ParseCounter;
use CommonSight\Sdk\Source\ParseResult;
use CommonSight\Sdk\Source\SourceParser;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Station\DoseRateReading;
use CommonSight\Sdk\Station\NewestPerStation;
use CommonSight\Sdk\Text\UtcTimeParser;

/**
 * Converts the PAA export layer into DoseRateReadings: one row per station and hour with the mean in µSv/h and the
 * start and end of the hour in UTC; the newest row per station counts, its time is the end of the hour. The layer has
 * no station id, so the name of the station identifies it (unique, checked 2026-12-12).
 */
final class PaaParser implements SourceParser
{
    public function __construct(
        private readonly JsonBody $json,
        private readonly UtcTimeParser $time,
    ) {}

    public function parse(HttpResponse $response, ParseContext $context): ParseResult
    {
        $data = $this->json->decode($response);
        $features = $this->json->features($data);
        // What the server says it returned, not the rows counted: a recording for the tests is trimmed.
        $returned = $data->get('numberReturned')->int() ?? count($features);
        if (($data->get('numberMatched')->int() ?? 0) > $returned) {
            throw new UnreadableResponse(sprintf('PAA response cut off: %d of %d rows', $returned, $data->get('numberMatched')->int()));
        }
        $counter = new ParseCounter();
        /** @var NewestPerStation<array{Coordinate, float}> $newest */
        $newest = new NewestPerStation($counter);
        foreach ($features as $feature) {
            $this->offer($feature, $newest, $counter);
        }
        $readings = [];
        foreach ($newest->all() as $name => [$time, [$position, $value]]) {
            $counter->valid();
            $readings[] = new DoseRateReading('paa:' . $name, (string) $name, 'https://monitoring.paa.gov.pl/', 'PL', $position, $time, $value, 'µSv/h', '1h');
        }

        return new ParseResult($readings, $counter->statistics());
    }

    /** @param NewestPerStation<array{Coordinate, float}> $newest */
    private function offer(Decoded $feature, NewestPerStation $newest, ParseCounter $counter): void
    {
        $p = $feature->get('properties');
        $name = trim($p->get('stacja')->string() ?? '');
        $lon = $feature->get('geometry', 'coordinates', 0)->float();
        $lat = $feature->get('geometry', 'coordinates', 1)->float();
        $position = $lon === null || $lat === null ? null : Coordinate::tryFromLonLat($lon, $lat);
        $time = $this->time->parseUtc($p->get('d_kon_pom')->string());
        $value = $p->get('moc_dawki')->float();
        $reason = match (true) {
            $name === '' => 'missingId',
            $lon === null || $lat === null => 'missingPosition',
            $position === null => 'invalidPosition',
            $time === null => 'missingTime',
            $value === null || $value < 0 => 'invalidValue',
            default => null,
        };
        if ($reason !== null || $position === null || $time === null || $value === null) {
            $counter->rejected($reason ?? 'invalidValue');

            return;
        }
        $newest->offer($name, $time, [$position, $value]);
    }
}
