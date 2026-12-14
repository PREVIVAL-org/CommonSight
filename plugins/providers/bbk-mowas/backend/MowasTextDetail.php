<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Mowas;

use CommonSight\Model\Decoded;
use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\Mowas\Record\MowasWarning;
use CommonSight\Sdk\Source\DetailSource;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\RecordType;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Text\TextCleaner;

/**
 * Loads the names of the warning areas and the texts of a NINA message from warnings/<id>.json (CAP as JSON): the
 * overview has only a title, and the titles of the flood portals ("Warnung vor Hochwasser") do not name the district.
 * Takes the German block (de, de-DE; not de-LS, the plain-language version). Only new or changed messages (key ID and
 * version).
 */
final class MowasTextDetail implements DetailSource
{
    /** Area names kept per message; more are cut off with "…". */
    private const MAX_AREA_NAMES = 10;

    public function __construct(private readonly JsonBody $json, private readonly TextCleaner $text) {}

    public function cacheName(): string
    {
        return 'mowas-text';
    }

    public function cacheKey(object $record): string
    {
        $record = RecordType::expect($record, MowasWarning::class);

        return $record->id . '#' . $record->version;
    }

    public function request(object $record): HttpRequest
    {
        $record = RecordType::expect($record, MowasWarning::class);

        return new HttpRequest('https://warnung.bund.de/api31/warnings/' . rawurlencode($record->id) . '.json', 'application/json', MowasRequest::SOURCE_ID, $record->id);
    }

    public function extract(object $record, HttpResponse $response): ?array
    {
        try {
            $info = $this->german($this->json->decode($response)->get('info')->list());
        } catch (UnreadableResponse) {
            return null; // The message stays without area name and texts, query in the next run.
        }
        if ($info === null) {
            return null;
        }
        $areas = array_values(array_unique(array_filter(array_map(fn(Decoded $a): string => $this->text->clean($a->get('areaDesc')->raw()), $info->get('area')->list()))));
        if (count($areas) > self::MAX_AREA_NAMES) {
            // Nationwide messages (e.g. the warning day) list hundreds of districts; card and tooltip show only the first.
            $areas = [...array_slice($areas, 0, self::MAX_AREA_NAMES), '…'];
        }
        $detail = [
            'area' => implode(', ', $areas),
            'description' => $this->text->clean($info->get('description')->raw()),
            'instruction' => $this->text->clean($info->get('instruction')->raw()),
        ];

        return array_filter($detail) === [] ? null : $detail;
    }

    public function apply(object $record, array $detail): object
    {
        $record = RecordType::expect($record, MowasWarning::class);
        $text = static fn(string $key): string => is_string($detail[$key] ?? null) ? $detail[$key] : '';

        return $record->withText($text('area'), $text('description'), $text('instruction'));
    }

    public function expiresAt(object $record): ?UtcInstant
    {
        return RecordType::expect($record, MowasWarning::class)->expiresDate;
    }

    /** @param list<Decoded> $infos */
    private function german(array $infos): ?Decoded
    {
        foreach ($infos as $info) {
            $language = strtolower((string) $info->get('language')->string());
            if ($language === 'de' || ($language !== 'de-ls' && str_starts_with($language, 'de-'))) {
                return $info;
            }
        }

        return null;
    }
}
