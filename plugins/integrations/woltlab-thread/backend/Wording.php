<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Decoded;

/**
 * The German words of the thread, kept by the plugin itself (decided with the product owner 2026-12-16): the core
 * resolves no texts on the server. The table follows the wording of the box (U-83) at the time of writing; a hazard
 * it does not know is replaced by the title of the warning, a source it does not know by the host of the link.
 */
final class Wording
{
    private const AWARENESS = ['yellow' => 'Gelb', 'orange' => 'Orange', 'red' => 'Rot'];

    private const SEVERITY = [
        'Extreme' => 'Extrem',
        'Severe' => 'Schwer',
        'Moderate' => 'Mäßig',
        'Minor' => 'Gering',
        'Unknown' => 'Unbekannte Stufe',
    ];

    private const HAZARDS = [
        'hazard.wind' => 'Wind',
        'hazard.rain' => 'Regen',
        'hazard.snow' => 'Schnee',
        'hazard.ice' => 'Glatteis',
        'hazard.thunderstorm' => 'Gewitter',
        'hazard.heat' => 'Hitze',
        'hazard.cold' => 'Kälte',
        'hazard.civilProtection' => 'Bevölkerungsschutz',
        'hazard.weather' => 'Unwetter',
        'source.bbk-mowas.hazard.flood' => 'Hochwasser',
        'source.bbk-mowas.hazard.police' => 'Polizeimeldung',
    ];

    /** Sources by the prefix of the item id, for items that do not name their source (the layer's default). */
    private const SOURCES = [
        'geosphere:' => 'GeoSphere Austria',
        'at-alert:' => 'AT-Alert',
        'dwd:' => 'Deutscher Wetterdienst',
        'mowas:' => 'BBK / NINA',
        'meteoalarm:' => 'MeteoAlarm',
        'alertswiss:' => 'Alertswiss',
        'appa-bz:' => 'Agentur für Bevölkerungsschutz Südtirol',
    ];

    /** The level of an IT security entry by its rank, in the wording of its card (Q-IT-11). */
    private const RANKS = [1 => 'Gering', 2 => 'Mäßig', 3 => 'Schwer', 4 => 'Extrem'];

    /** What an IT security entry affects, as its card names it (Q-IT-12). */
    private const CATEGORIES = [
        'mobile' => 'Smartphone & Tablet',
        'computer' => 'Computer & Betriebssystem',
        'browser' => 'Browser',
        'apps' => 'Apps & Programme',
        'network' => 'Router & Heimnetz',
        'smarthome' => 'Smart Home',
        'payment' => 'Online-Banking & Bezahlen',
        'accounts' => 'Konten & Online-Dienste',
    ];

    /** "Warnstufe Schwer · Browser" for an IT security entry; without a level only what it affects (X-WT-12). */
    public function advisoryHead(Decoded $item): string
    {
        $level = self::RANKS[$item->get('level', 'rank')->int() ?? 0] ?? null;
        $category = self::CATEGORIES[$item->get('category')->string() ?? ''] ?? null;

        return implode(' · ', array_filter([$level === null ? null : 'Warnstufe ' . $level, $category], static fn(?string $part): bool => $part !== null));
    }

    /** The level for the title: the colour where the source has one ("Orange"), otherwise the severity ("Schwer"). */
    public function level(Decoded $item): string
    {
        $awareness = $item->get('awareness')->string();
        if ($awareness !== null && isset(self::AWARENESS[$awareness])) {
            return self::AWARENESS[$awareness];
        }

        return self::SEVERITY[$item->get('severity')->string() ?? 'Unknown'] ?? self::SEVERITY['Unknown'];
    }

    /** The level as the box writes it: "Warnstufe Orange", or the severity. */
    public function levelLabel(Decoded $item): string
    {
        $awareness = $item->get('awareness')->string();

        return $awareness !== null && isset(self::AWARENESS[$awareness]) ? 'Warnstufe ' . self::AWARENESS[$awareness] : $this->level($item);
    }

    public function hazard(Decoded $item): string
    {
        $hazard = $item->get('hazard');
        $key = $hazard->get('key')->string() ?? '';
        if ($key === 'hazard.source') {
            $text = trim($hazard->get('params', 'text')->string() ?? '');
            if ($text !== '') {
                return $text;
            }
        }

        return self::HAZARDS[$key] ?? trim($item->get('title')->string() ?? '');
    }

    public function source(Decoded $item): string
    {
        $source = trim($item->get('source')->string() ?? '');
        if ($source !== '') {
            return $source;
        }
        $id = $item->get('id')->string() ?? '';
        foreach (self::SOURCES as $prefix => $name) {
            if (str_starts_with($id, $prefix)) {
                return $name;
            }
        }

        return (string) parse_url($item->get('url')->string() ?? '', PHP_URL_HOST);
    }
}
