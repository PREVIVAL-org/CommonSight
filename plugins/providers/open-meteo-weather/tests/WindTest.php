<?php

declare(strict_types=1);

namespace CommonSight\Plugin\OpenMeteoWeather\Tests;

use CommonSight\Model\Fact;
use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Item\ModelValueItem;
use CommonSight\Model\Place\City;
use CommonSight\Model\Value\Coordinate;
use CommonSight\Model\Value\RegionId;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\OpenMeteoWeather\OpenMeteoParser;
use CommonSight\Plugin\OpenMeteoWeather\OpenMeteoRequest;
use CommonSight\Plugin\OpenMeteoWeather\WeatherCodeSummary;
use CommonSight\Plugin\OpenMeteoWeather\WeatherMapper;
use CommonSight\Sdk\Place\CityDirectory;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\ParseResult;
use CommonSight\Sdk\Text\UtcTimeParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** Q-WE-06: wind direction as a compass point and gusts as additional values of the weather places. */
#[Group('Q-WE-06')]
final class WindTest extends TestCase
{
    private const NOW = '2026-12-16T12:00:00Z';
    private const WIND = 'source.open-meteo-weather.fact.wind';
    private const DIRECTION = 'source.open-meteo-weather.fact.windDirection';
    private const GUSTS = 'source.open-meteo-weather.fact.gusts';
    private const HUMIDITY = 'source.open-meteo-weather.fact.humidity';
    private const PRECIPITATION = 'source.open-meteo-weather.fact.precipitation';

    /** The values of AC02, from which single cases leave out or change one. */
    private const CURRENT = [
        'time' => '2026-12-16T11:45',
        'interval' => 900,
        'temperature_2m' => 3.4,
        'relative_humidity_2m' => 37,
        'weather_code' => 3,
        'wind_speed_10m' => 14.8,
        'wind_direction_10m' => 225,
        'wind_gusts_10m' => 31.3,
        'precipitation' => 0.0,
    ];

    public function testQWE06AC01TC01TheRequestAsksForDirectionAndGusts(): void
    {
        foreach ([Scope::DE, Scope::AT, Scope::CH, Scope::Border] as $scope) {
            $request = (new OpenMeteoRequest($this->cities()))->requestsFor($scope, UtcInstant::fromIso(self::NOW))[0];
            parse_str((string) parse_url($request->url, PHP_URL_QUERY), $query);
            $current = explode(',', (string) $query['current']);

            foreach (['temperature_2m', 'relative_humidity_2m', 'weather_code', 'wind_speed_10m', 'precipitation', 'wind_direction_10m', 'wind_gusts_10m'] as $name) {
                self::assertContains($name, $current, $scope->value . ': ' . $name);
            }
        }
    }

    public function testQWE06AC02TC01AllFactsInOrder(): void
    {
        self::assertSame([
            [self::WIND, 14.8, 'km/h'],
            [self::DIRECTION, 'SW', null],
            [self::GUSTS, 31.3, 'km/h'],
            [self::HUMIDITY, 37.0, '%'],
            [self::PRECIPITATION, 0.0, 'mm'],
        ], $this->facts(self::CURRENT));
    }

    public function testQWE06AC02TC02TheGermanLabels(): void
    {
        $messages = json_decode((string) file_get_contents(__DIR__ . '/../messages/de.json'), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('Richtung', $messages[self::DIRECTION]);
        self::assertSame('Böen', $messages[self::GUSTS]);
    }

    /** @return iterable<string, array{float, string}> */
    public static function compassPoints(): iterable
    {
        yield 'TC01 0°' => [0, 'N'];
        yield 'TC02 22°' => [22, 'N'];
        yield 'TC03 22.5° boundary' => [22.5, 'NO'];
        yield 'TC04 45°' => [45, 'NO'];
        yield 'TC05 67.4°' => [67.4, 'NO'];
        yield 'TC06 90°' => [90, 'O'];
        yield 'TC07 135°' => [135, 'SO'];
        yield 'TC08 180°' => [180, 'S'];
        yield 'TC09 202.4°' => [202.4, 'S'];
        yield 'TC10 202.5° boundary' => [202.5, 'SW'];
        yield 'TC11 270°' => [270, 'W'];
        yield 'TC12 315°' => [315, 'NW'];
        yield 'TC13 337.4°' => [337.4, 'NW'];
        yield 'TC14 337.5° boundary' => [337.5, 'N'];
        yield 'TC15 360°' => [360, 'N'];
    }

    #[DataProvider('compassPoints')]
    public function testQWE06AC03CompassPoint(float $degrees, string $point): void
    {
        self::assertSame($point, $this->direction(['wind_direction_10m' => $degrees] + self::CURRENT));
    }

    public function testQWE06AC04TC01DirectionAlsoAtCalm(): void
    {
        self::assertSame('N', $this->direction(['wind_speed_10m' => 0.0, 'wind_direction_10m' => 0] + self::CURRENT));
    }

    public function testQWE06AC05TC01MissingDirectionLeavesOnlyItOut(): void
    {
        $current = self::CURRENT;
        unset($current['wind_direction_10m']);

        self::assertSame([self::WIND, self::GUSTS, self::HUMIDITY, self::PRECIPITATION], $this->labels($current));
        $this->assertPlaceIsValid($current);
    }

    public function testQWE06AC06TC01MissingGustsLeaveOnlyThemOut(): void
    {
        $current = self::CURRENT;
        unset($current['wind_gusts_10m']);

        self::assertSame([self::WIND, self::DIRECTION, self::HUMIDITY, self::PRECIPITATION], $this->labels($current));
        $this->assertPlaceIsValid($current);
    }

    /** @return iterable<string, array{float}> */
    public static function outOfRange(): iterable
    {
        yield 'TC01 -5°' => [-5];
        yield 'TC02 400°' => [400];
    }

    #[DataProvider('outOfRange')]
    public function testQWE06AC07DirectionOutOfRangeIsLeftOut(float $degrees): void
    {
        self::assertSame(
            [self::WIND, self::GUSTS, self::HUMIDITY, self::PRECIPITATION],
            $this->labels(['wind_direction_10m' => $degrees] + self::CURRENT),
        );
    }

    #[Group('Q-WE-07')]
    public function testQWE07AC01TC01WindFactsAreMarkedForTheTooltip(): void
    {
        $records = $this->parse(self::CURRENT)->records;
        $item = (new WeatherMapper(new WeatherCodeSummary()))->map($records[0], $this->context());
        self::assertInstanceOf(ModelValueItem::class, $item);
        $marks = array_map(static fn(Fact $f): array => [$f->label->key, $f->jsonSerialize()['tooltip'] ?? null], $item->facts);

        self::assertSame([
            [self::WIND, true],
            [self::DIRECTION, true],
            [self::GUSTS, true],
            [self::HUMIDITY, null],
            [self::PRECIPITATION, null],
        ], $marks);
    }

    private function cities(): CityDirectory
    {
        return new CityDirectory([new City('at-wien', Scope::AT, 'Wien', Coordinate::fromLatLon(48.2, 16.38), RegionId::austrianState(9))]);
    }

    /** @param array<string, mixed> $current */
    private function parse(array $current): ParseResult
    {
        $request = new HttpRequest('https://api.open-meteo.com/v1/forecast', 'application/json', 'open-meteo-weather');
        $body = json_encode(['latitude' => 48.2, 'longitude' => 16.38, 'current' => $current], JSON_THROW_ON_ERROR);
        $parser = new OpenMeteoParser(new JsonBody(), new UtcTimeParser(), $this->cities(), 'temperature_2m');

        return $parser->parse(new HttpResponse($request, 200, $body), $this->context());
    }

    private function context(): ParseContext
    {
        return new ParseContext(Scope::AT, UtcInstant::fromIso(self::NOW));
    }

    /**
     * @param array<string, mixed> $current
     * @return list<array{string, int|float|string, string|null}>
     */
    private function facts(array $current): array
    {
        $records = $this->parse($current)->records;
        self::assertCount(1, $records);
        $item = (new WeatherMapper(new WeatherCodeSummary()))->map($records[0], $this->context());
        self::assertInstanceOf(ModelValueItem::class, $item);

        return array_map(static fn(Fact $f): array => [$f->label->key, $f->value, $f->unit], $item->facts);
    }

    /**
     * @param array<string, mixed> $current
     * @return list<string>
     */
    private function labels(array $current): array
    {
        return array_map(static fn(array $f): string => $f[0], $this->facts($current));
    }

    /** @param array<string, mixed> $current */
    private function direction(array $current): ?string
    {
        foreach ($this->facts($current) as [$label, $value]) {
            if ($label === self::DIRECTION) {
                return (string) $value;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $current */
    private function assertPlaceIsValid(array $current): void
    {
        $statistics = $this->parse($current)->statistics;
        self::assertSame(1, $statistics->valid);
        self::assertSame(0, $statistics->rejected);
    }
}
