<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Decoded;
use CommonSight\Sdk\Integration\ActionSubject;

/**
 * Writes the thread from the item of the snapshot, never from anything the browser sent (X-05.AC06): the title, led
 * by a tag in brackets (X-WT-05, X-WT-11), and the first post as labelled fields (X-WT-06, X-WT-12), a field without content left out, the
 * source with the link it delivers, and a link back to the entry in the Lagezentrum (X-WT-14).
 */
final class ThreadWriter
{
    private const MAX_TITLE = 255;
    /** A filter text in the link to the Lagezentrum is cut after this many characters, at a space (X-WT-14). */
    private const MAX_FILTER = 100;
    private const WARNING_TAG = 'WARNSTUFE';
    private const ADVISORY_TAG = 'IT-SECURITY';
    private const PAGE_LINK = 'Im Lagezentrum ansehen';
    private const ZONES = ['DE' => 'Europe/Berlin', 'AT' => 'Europe/Vienna', 'CH' => 'Europe/Zurich'];

    public function __construct(private Wording $wording = new Wording()) {}

    public function draft(ActionSubject $subject): ThreadDraft
    {
        return $subject->item->get('kind')->string() === 'advisory' ? $this->advisoryDraft($subject) : $this->warningDraft($subject);
    }

    /** The thread of a warning: "[<country> WARNSTUFE <LEVEL>] <hazard>: <area>" (X-WT-05) and its fields (X-WT-06). */
    private function warningDraft(ActionSubject $subject): ThreadDraft
    {
        $item = $subject->item;
        $zone = $this->zone($subject);
        $level = $this->wording->level($item);
        $hazard = $this->wording->hazard($item);
        $area = trim($item->get('area')->string() ?? '');
        [$content, $advice] = $this->texts($item);
        $from = $this->time($item->get('onset')->string(), $zone);
        $until = $this->time($item->get('expires')->string(), $zone);
        $filter = $area !== '' ? $area : trim($item->get('title')->string() ?? '');

        $paragraphs = array_values(array_filter([
            Paragraph::field('Warnstufe:', $level),
            $hazard === '' ? null : Paragraph::field('Warnung vor:', $hazard),
            $area === '' ? null : Paragraph::field('Warnregion:', $area),
            $from === null ? null : Paragraph::field('Gültig ab:', $from),
            $until === null ? null : Paragraph::field('Gültig bis:', $until),
            $content === [] ? null : Paragraph::block('Warninhalt:', ...$content),
            $advice === [] ? null : Paragraph::block('Maßnahmenempfehlung:', ...$advice),
            Paragraph::linked('Originalquelle:', $this->wording->source($item), $item->get('url')->string()),
            new Paragraph('', self::PAGE_LINK, $this->pageLink($subject, $this->region($subject), 'events', $filter)),
        ]));
        $tag = self::tag($this->country($subject), self::WARNING_TAG . ' ' . mb_strtoupper($level));
        $title = $tag . implode(': ', array_filter([$hazard, $area], static fn(string $part): bool => $part !== ''));

        return new ThreadDraft($this->cut($title), $paragraphs);
    }

    /**
     * The thread of an IT security entry: "[IT-SECURITY] <title>", for an entry that concerns one country
     * "[<country> IT-SECURITY] <title>" (X-WT-11), and its fields (X-WT-12).
     */
    private function advisoryDraft(ActionSubject $subject): ThreadDraft
    {
        $item = $subject->item;
        $title = trim($item->get('title')->string() ?? '');
        $level = $this->wording->advisoryLevel($item);
        $category = $this->wording->advisoryCategory($item);
        $published = $this->time($item->get('time')->string(), $this->zone($subject));
        $summary = trim($item->get('summary')->string() ?? '');
        $reference = trim($item->get('reference')->string() ?? '');

        $paragraphs = array_values(array_filter([
            $level === null ? null : Paragraph::field('Warnstufe:', $level),
            $category === null ? null : Paragraph::field('Betrifft:', $category),
            $published === null ? null : Paragraph::field('Veröffentlicht:', $published),
            $summary === '' ? null : Paragraph::block('Beschreibung:', $summary),
            Paragraph::linked('Originalquelle:', $this->wording->source($item), $item->get('url')->string()),
            new Paragraph('', self::PAGE_LINK, $this->pageLink($subject, null, 'itsecurity', $reference !== '' ? $reference : $title)),
        ]));

        $country = mb_strtoupper($item->get('affectedCountry')->string() ?? '');

        return new ThreadDraft($this->cut(self::tag($country, self::ADVISORY_TAG) . $title), $paragraphs);
    }

    /**
     * The texts of a warning in the order delivered, sorted into what it says and what it advises (X-WT-06).
     *
     * @return array{list<string>, list<string>} content, advice
     */
    private function texts(Decoded $item): array
    {
        $content = [];
        $advice = [];
        foreach ($item->get('sections')->list() as $section) {
            $text = trim($section->get('text')->string() ?? '');
            if ($text === '') {
                continue;
            }
            if ($section->get('heading')->string() === 'advice') {
                $advice[] = $text;
            } else {
                $content[] = $text;
            }
        }

        return [$content, $advice];
    }

    /** The tag that leads a title: "[DE WARNSTUFE GELB] ", without a country "[IT-SECURITY] ". */
    private static function tag(string $country, string $word): string
    {
        return '[' . ($country === '' ? '' : $country . ' ') . $word . '] ';
    }

    /** The country of a warning: the one of its snapshot, for a warning of the border zone its own; '' if unknown. */
    private function country(ActionSubject $subject): string
    {
        $code = $subject->scope->isCountry() ? $subject->scope->value : ($subject->item->get('country')->string() ?? '');

        return mb_strtoupper($code);
    }

    private function cut(string $title): string
    {
        return mb_strlen($title) <= self::MAX_TITLE ? $title : mb_substr($title, 0, self::MAX_TITLE - 1) . '…';
    }

    private function zone(ActionSubject $subject): \DateTimeZone
    {
        return new \DateTimeZone(self::ZONES[$subject->scope->value] ?? 'Europe/Berlin');
    }

    private function time(?string $iso, \DateTimeZone $zone): ?string
    {
        if ($iso === null) {
            return null;
        }
        try {
            return (new \DateTimeImmutable($iso))->setTimezone($zone)->format('d.m., H:i');
        } catch (\Exception) {
            return null;
        }
    }

    /** The first region of the warning in its own country, for the selection of the link (U-62). */
    private function region(ActionSubject $subject): ?string
    {
        foreach ($subject->item->get('regionIds')->strings() as $region) {
            if (str_starts_with($region, $subject->scope->value . '-')) {
                return $region;
            }
        }

        return null;
    }

    /**
     * The start page with the country (and region) of the entry in its view, filtered to the entry (X-WT-14, U-62 `q`).
     */
    private function pageLink(ActionSubject $subject, ?string $region, string $view, string $filter): string
    {
        $query = array_filter([
            'country' => $subject->scope->value,
            'region' => $region,
            'view' => $view,
            'q' => $this->filter($filter),
        ], static fn(?string $value): bool => $value !== null && $value !== '');

        return $subject->pageUrl . (str_contains($subject->pageUrl, '?') ? '&' : '?') . http_build_query($query);
    }

    /** A filter text of at most 100 characters: a longer one ends with the last whole word that fits (X-WT-14). */
    private function filter(string $text): string
    {
        if (mb_strlen($text) <= self::MAX_FILTER) {
            return $text;
        }
        $space = mb_strrpos(mb_substr($text, 0, self::MAX_FILTER + 1), ' ');

        return $space === false || $space === 0 ? mb_substr($text, 0, self::MAX_FILTER) : rtrim(mb_substr($text, 0, $space));
    }
}
