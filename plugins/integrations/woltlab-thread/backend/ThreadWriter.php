<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Decoded;
use CommonSight\Sdk\Integration\ActionSubject;

/**
 * Writes the thread from the item of the snapshot, never from anything the browser sent (X-05.AC06). For a warning:
 * the title "<level> <hazard>: <area>" (X-WT-05) and the first post (X-WT-06): level and hazard, area, validity, the
 * texts of the warning as delivered, its source with its link, and a link back to the start page. For an IT security
 * entry: see advisoryDraft() (X-WT-11, X-WT-12).
 */
final class ThreadWriter
{
    private const MAX_TITLE = 255;
    private const ZONES = ['DE' => 'Europe/Berlin', 'AT' => 'Europe/Vienna', 'CH' => 'Europe/Zurich'];

    public function __construct(private Wording $wording = new Wording()) {}

    public function draft(ActionSubject $subject): ThreadDraft
    {
        $item = $subject->item;
        if ($item->get('kind')->string() === 'advisory') {
            return $this->advisoryDraft($subject);
        }
        $zone = new \DateTimeZone(self::ZONES[$subject->scope->value] ?? 'Europe/Berlin');
        $paragraphs = [new Paragraph($this->wording->levelLabel($item) . ' · ' . $this->wording->hazard($item))];
        $area = trim($item->get('area')->string() ?? '');
        if ($area !== '') {
            $paragraphs[] = new Paragraph($area);
        }
        $validity = $this->validity($item, $zone);
        if ($validity !== null) {
            $paragraphs[] = new Paragraph($validity);
        }
        foreach ($item->get('sections')->list() as $section) {
            $text = trim($section->get('text')->string() ?? '');
            if ($text !== '') {
                $paragraphs[] = new Paragraph($text);
            }
        }
        $paragraphs[] = new Paragraph('Quelle: ', $this->wording->source($item), $item->get('url')->string());
        $paragraphs[] = new Paragraph('', 'In CommonSight ansehen', $this->pageLink($subject));

        return new ThreadDraft($this->title($item, $area), $paragraphs);
    }

    /**
     * The thread of an IT security entry (X-WT-11, X-WT-12): its title as delivered; level and what it affects, when
     * it was published, its short text, its source with its link, and a link back to the view "IT-Security".
     */
    private function advisoryDraft(ActionSubject $subject): ThreadDraft
    {
        $item = $subject->item;
        $zone = new \DateTimeZone(self::ZONES[$subject->scope->value] ?? 'Europe/Berlin');
        $paragraphs = [];
        $head = $this->wording->advisoryHead($item);
        if ($head !== '') {
            $paragraphs[] = new Paragraph($head);
        }
        $published = $this->time($item->get('time')->string(), $zone);
        if ($published !== null) {
            $paragraphs[] = new Paragraph('Veröffentlicht: ' . $published);
        }
        $summary = trim($item->get('summary')->string() ?? '');
        if ($summary !== '') {
            $paragraphs[] = new Paragraph($summary);
        }
        $paragraphs[] = new Paragraph('Quelle: ', $this->wording->source($item), $item->get('url')->string());
        $link = $subject->pageUrl . (str_contains($subject->pageUrl, '?') ? '&' : '?') . http_build_query(['country' => $subject->scope->value, 'view' => 'itsecurity']);
        $paragraphs[] = new Paragraph('', 'In CommonSight ansehen', $link);

        return new ThreadDraft($this->cut(trim($item->get('title')->string() ?? '')), $paragraphs);
    }

    private function title(Decoded $item, string $area): string
    {
        return $this->cut(trim($this->wording->level($item) . ' ' . $this->wording->hazard($item)) . ($area === '' ? '' : ': ' . $area));
    }

    private function cut(string $title): string
    {
        return mb_strlen($title) <= self::MAX_TITLE ? $title : mb_substr($title, 0, self::MAX_TITLE - 1) . '…';
    }

    /** "Gültig ab 28.09., 12:00 bis 29.09., 08:00" in the time zone of the country, as the box writes it. */
    private function validity(Decoded $item, \DateTimeZone $zone): ?string
    {
        $from = $this->time($item->get('onset')->string(), $zone);
        $until = $this->time($item->get('expires')->string(), $zone);

        return match (true) {
            $from !== null && $until !== null => 'Gültig ab ' . $from . ' bis ' . $until,
            $from !== null => 'Gültig ab ' . $from,
            $until !== null => 'Gültig bis ' . $until,
            default => null,
        };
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

    /** The start page with country and region of the warning in the view "Warnungen" (U-62). */
    private function pageLink(ActionSubject $subject): string
    {
        $country = $subject->scope->value;
        $query = ['country' => $country];
        foreach ($subject->item->get('regionIds')->strings() as $region) {
            if (str_starts_with($region, $country . '-')) {
                $query['region'] = $region;
                break;
            }
        }
        $query['view'] = 'events';

        return $subject->pageUrl . (str_contains($subject->pageUrl, '?') ? '&' : '?') . http_build_query($query);
    }
}
