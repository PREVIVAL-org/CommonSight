<?php

declare(strict_types=1);

namespace CommonSight\Plugin\NazNadam;

use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\ParseCounter;
use CommonSight\Sdk\Source\ParseResult;
use CommonSight\Sdk\Source\SourceParser;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Station\DoseRateReading;
use CommonSight\Sdk\Station\StationDirectory;

/**
 * Converts the page fragment of one NADAM probe into a DoseRateReading: a table with one row per hour (time in UTC,
 * dose rate in nSv/h, precipitation, remarks); the newest row with a value counts, converted to µSv/h like the other
 * networks. A row names the start of its hour (the file written at 08:00 UTC ends with the row 07:00, 2026-12-12);
 * the reading carries the end of the hour, like the other networks. The fragment is ISO-8859-1 and names the station in its heading; the position comes from the master data.
 */
final class NazNadamParser implements SourceParser
{
    /** A row of the table: "<td>12.12.2026 07:00</td>", then the cell of the dose rate, "<b>99</b>" or empty. */
    private const ROW = '~<td>\s*(\d{2})\.(\d{2})\.(\d{4})\s+(\d{2}):(\d{2})\s*</td>\s*<td>\s*(?:<b>\s*)?(\d+(?:[.,]\d+)?)?~';
    private const HEADING = '~<h3>\s*Nadam-Messwerte der Station\s+([^<]+?)\s*</h3>~u';
    private const HOUR_SEC = 3600;
    /** Link to the probe on the page of the NAZ (Appendix A). */
    private const INFO_URL = 'https://www.naz.ch/aktuell/zeitverlauf#';

    public function __construct(private readonly StationDirectory $stations) {}

    public function parse(HttpResponse $response, ParseContext $context): ParseResult
    {
        $code = $response->request->key;
        $station = $this->stations->find($code);
        if ($station === null) {
            throw new UnreadableResponse('NADAM station unknown: ' . $code);
        }
        $html = mb_check_encoding($response->body, 'UTF-8') ? $response->body : mb_convert_encoding($response->body, 'UTF-8', 'ISO-8859-1');
        if (preg_match_all(self::ROW, $html, $rows, PREG_SET_ORDER) < 1) {
            throw new UnreadableResponse('NADAM page without hourly values: ' . $code);
        }
        $counter = new ParseCounter();
        $newest = $this->newest($rows);
        if ($newest === null) {
            // A probe without a value in the last days is out of operation: not a format error.
            $counter->skipped();

            return new ParseResult([], $counter->statistics());
        }
        $counter->valid();
        [$time, $nanosievert] = $newest;
        $title = preg_match(self::HEADING, $html, $heading) === 1 ? html_entity_decode($heading[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : $station->name;

        return new ParseResult([
            new DoseRateReading('nadam:' . $code, $title, self::INFO_URL . rawurlencode($code), null, $station->position, $time, round($nanosievert / 1000, 3), 'µSv/h', '1h'),
        ], $counter->statistics());
    }

    /**
     * The newest row that has a value.
     *
     * @param list<array<int, string>> $rows matches of ROW; the value is missing in a row without one
     * @return array{UtcInstant, float}|null
     */
    private function newest(array $rows): ?array
    {
        $newest = null;
        foreach ($rows as $row) {
            if (!isset($row[6]) || $row[6] === '' || !checkdate((int) $row[2], (int) $row[1], (int) $row[3])) {
                continue;
            }
            $time = UtcInstant::fromIso(sprintf('%s-%s-%sT%s:%s:00Z', $row[3], $row[2], $row[1], $row[4], $row[5]))->plusSeconds(self::HOUR_SEC);
            if ($newest === null || $time->isAfter($newest[0])) {
                $newest = [$time, (float) str_replace(',', '.', $row[6])];
            }
        }

        return $newest;
    }
}
