<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Mowas\Tests;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Item\WarningItem;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\Mowas\MowasMapper;
use CommonSight\Plugin\Mowas\MowasTextDetail;
use CommonSight\Plugin\Mowas\NinaFeed;
use CommonSight\Plugin\Mowas\Record\MowasWarning;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\WarningSections;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

/** The area names and texts of a NINA message: the titles of the flood portals do not name the district. */
final class MowasTextDetailTest extends TestCase
{
    public function testFloodMessageNamesItsDistricts(): void
    {
        $item = $this->mapped($this->warning('lhp.HOCHWASSERZENTRALEN.DE.NI', NinaFeed::Lhp), 'lhp-detail.json');

        self::assertSame('Lkr. Celle, Lkr. Heidekreis', $item->area, 'each district once, in the order of the message');
        self::assertSame(['description'], array_map(static fn($s): string => $s->heading->value, $item->sections));
        self::assertSame('Die Pegel Celle/Aller und Marklendorf/Aller haben die Meldestufe 1 überschritten. Ausblick: Die Wasserstände steigen weiter.', $item->sections[0]->text);
    }

    public function testTakesTheGermanBlockNotThePlainLanguageOne(): void
    {
        $item = $this->mapped($this->warning('mow.DE-SL-SLS-W038-20260904-000', NinaFeed::Mowas), 'mowas-detail.json');

        self::assertSame('Biringen, Fürweiler, Gerlfangen und Oberesch - Gde. ReSi', $item->area);
        self::assertSame(['description', 'advice'], array_map(static fn($s): string => $s->heading->value, $item->sections));
        self::assertSame('Im Trinkwasser wurden Bakterien nachgewiesen.', $item->sections[0]->text);
    }

    public function testNoDetailWithoutGermanBlockOrFromAnUnreadableResponse(): void
    {
        $detail = $this->detail();
        $warning = $this->warning('x', NinaFeed::Mowas);

        self::assertNull($detail->extract($warning, Fixtures::response('bbk-mowas', 'warning.geojson')), 'GeoJSON has no info blocks');
        self::assertNull($detail->extract($warning, Fixtures::response('bbk-mowas', 'lhp.json')), 'a list is no message');
    }

    public function testNationwideMessageKeepsTheFirstTenAreaNames(): void
    {
        $areas = array_map(static fn(int $n): array => ['areaDesc' => 'Lkr. ' . $n], range(1, 400));
        $body = json_encode(['info' => [['language' => 'de', 'area' => $areas]]], JSON_THROW_ON_ERROR);

        $detail = $this->detail()->extract($this->warning('x', NinaFeed::Mowas), new HttpResponse(new HttpRequest('https://warnung.bund.de/', 'application/json', 'bbk-mowas'), 200, $body));

        self::assertSame('Lkr. 1, Lkr. 2, Lkr. 3, Lkr. 4, Lkr. 5, Lkr. 6, Lkr. 7, Lkr. 8, Lkr. 9, Lkr. 10, …', $detail['area'] ?? null);
    }

    public function testRequestsTheJsonOfTheMessageKeyedByVersion(): void
    {
        $warning = $this->warning('lhp.LHP.BY.16693_477', NinaFeed::Lhp);

        self::assertSame('https://warnung.bund.de/api31/warnings/lhp.LHP.BY.16693_477.json', $this->detail()->request($warning)->url);
        self::assertSame('lhp.LHP.BY.16693_477#3', $this->detail()->cacheKey($warning));
    }

    public function testWithoutDetailTheAreaStaysEmpty(): void
    {
        $item = (new MowasMapper(new WarningSections()))->map($this->warning('x', NinaFeed::Lhp), new ParseContext(Scope::DE, UtcInstant::fromIso('2026-09-28T12:00:00Z')));

        self::assertInstanceOf(WarningItem::class, $item);
        self::assertSame(['', []], [$item->area, $item->sections]);
    }

    private function mapped(MowasWarning $warning, string $case): WarningItem
    {
        $detail = $this->detail();
        $extracted = $detail->extract($warning, Fixtures::response('bbk-mowas', $case));
        self::assertNotNull($extracted);
        $item = (new MowasMapper(new WarningSections()))->map($detail->apply($warning, $extracted), new ParseContext(Scope::DE, UtcInstant::fromIso('2026-09-28T12:00:00Z')));
        self::assertInstanceOf(WarningItem::class, $item);

        return $item;
    }

    private function warning(string $id, NinaFeed $feed): MowasWarning
    {
        return new MowasWarning($id, 3, 'Warnung vor Hochwasser', null, null, 'Moderate', $feed);
    }

    private function detail(): MowasTextDetail
    {
        return new MowasTextDetail(new JsonBody(), new TextCleaner());
    }
}
