<?php

declare(strict_types=1);

namespace CommonSight\Plugin\NazNadam\Tests;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Place\Station;
use CommonSight\Model\Value\Coordinate;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\NazNadam\NazNadamParser;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Station\DoseRateReading;
use CommonSight\Sdk\Station\StationDirectory;
use PHPUnit\Framework\TestCase;

/** Q-RA-CH-*: the page fragment of a NADAM probe; the newest hourly mean with a value counts. */
final class NazNadamParserTest extends TestCase
{
    private NazNadamParser $parser;
    private ParseContext $context;

    protected function setUp(): void
    {
        $this->parser = new NazNadamParser(new StationDirectory([new Station('TAE', 'Aadorf / Tanikon TG', Coordinate::fromLonLat(8.90485, 47.47983))]));
        $this->context = new ParseContext(Scope::CH, UtcInstant::fromIso('2026-12-12T11:00:00Z'));
    }

    public function testTheNewestRowWithAValueCountsInMicrosievert(): void
    {
        $html = "<h3>Nadam-Messwerte der Station Aadorf / T\xE4nikon TG</h3><table><tbody>"
            . $this->row('12.12.2026 05:00', '97') . $this->row('12.12.2026 07:00', '99') . $this->row('12.12.2026 06:00', '98')
            . $this->row('12.12.2026 08:00', null) . '</tbody></table>';

        $result = $this->parser->parse($this->response('TAE', $html), $this->context);
        $reading = $result->records[0];
        self::assertInstanceOf(DoseRateReading::class, $reading);
        self::assertSame(['nadam:TAE', 'Aadorf / Tänikon TG', 'https://www.naz.ch/aktuell/zeitverlauf#TAE'], [$reading->id, $reading->title, $reading->url], 'name from the heading, ISO-8859-1');
        self::assertSame(['2026-12-12T08:00:00Z', 0.099, 'µSv/h', '1h'], [$reading->time?->toIso(), $reading->value, $reading->unit, $reading->averaging], 'the end of the hour 07:00; the hour without a value does not count');
        self::assertNull($reading->country, 'a probe in DACH');
        self::assertSame([1, 0, 0], [$result->statistics->valid, $result->statistics->rejected, $result->statistics->skipped]);
    }

    public function testAProbeWithoutAnyValueIsOutOfOperation(): void
    {
        $result = $this->parser->parse($this->response('TAE', '<table>' . $this->row('12.12.2026 06:00', null) . $this->row('12.12.2026 07:00', null) . '</table>'), $this->context);

        self::assertSame([[], 0, 1], [$result->records, $result->statistics->valid, $result->statistics->skipped]);
    }

    public function testTheNameOfTheMasterDataWithoutAHeading(): void
    {
        $reading = $this->parser->parse($this->response('TAE', '<table>' . $this->row('12.12.2026 07:00', '104,5') . '</table>'), $this->context)->records[0];

        self::assertInstanceOf(DoseRateReading::class, $reading);
        self::assertSame(['Aadorf / Tanikon TG', 0.105], [$reading->title, $reading->value]);
    }

    public function testAPageWithoutTheTableIsUnreadable(): void
    {
        $this->expectException(UnreadableResponse::class);
        $this->parser->parse($this->response('TAE', '<html><body><h1>Nationale Alarmzentrale</h1></body></html>'), $this->context);
    }

    public function testAnUnknownStationIsUnreadable(): void
    {
        $this->expectException(UnreadableResponse::class);
        $this->parser->parse($this->response('XXX', '<table>' . $this->row('12.12.2026 07:00', '99') . '</table>'), $this->context);
    }

    /** A row as the NAZ writes it: time, dose rate, precipitation, remarks. */
    private function row(string $time, ?string $value): string
    {
        return "<tr>\n<td>" . $time . "</td>\n<td>\n" . ($value === null ? '' : '<b>' . $value . "</b>\n") . "</td>\n<td>\n<b>0</b>\n</td>\n<td>\n-\n</td>\n</tr>\n";
    }

    private function response(string $code, string $html): HttpResponse
    {
        return new HttpResponse(new HttpRequest('https://www.naz.ch/shared/HOUR/' . $code . '_de.html', 'text/html', 'naz-nadam', $code), 200, $html);
    }
}
