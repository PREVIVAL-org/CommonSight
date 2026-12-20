<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Bacs;

use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\News\FeedEntry;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\ParseCounter;
use CommonSight\Sdk\Source\ParseResult;
use CommonSight\Sdk\Source\SourceParser;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Sdk\Text\UtcTimeParser;

/**
 * Reads the entries of the page "Aktuelle Vorfälle" (no data interface: a redesign of the site breaks the source).
 * Each entry is a card (identifier="teaser-item") with its date ("18. November 2026"), its headline (h3) and the
 * link "Mehr über …"; the short text of the card is not taken (Q-IT-06). The date counts as 00:00 Europe/Zurich
 * (D-18). A page without a single readable entry has changed its structure: the fetch fails (Q-IT-08).
 */
final class BacsParser implements SourceParser
{
    private const SITE = 'https://www.bacs.admin.ch';
    private const CARD = 'identifier="teaser-item"';
    private const DATE = '~class="meta-info__item"[^>]*>\s*(\d{1,2})\.\s*(\p{L}+)\s+(\d{4})\s*<~u';
    private const TITLE = '~<h3\b[^>]*>(.*?)</h3>~su';
    private const LINK = '~<a\b[^>]*\bhref="([^"]+)"~u';
    private const MONTHS = [
        'januar' => 1,
        'februar' => 2,
        'märz' => 3,
        'april' => 4,
        'mai' => 5,
        'juni' => 6,
        'juli' => 7,
        'august' => 8,
        'september' => 9,
        'oktober' => 10,
        'november' => 11,
        'dezember' => 12,
    ];

    public function __construct(
        private readonly UtcTimeParser $time,
        private readonly TextCleaner $text,
    ) {}

    public function parse(HttpResponse $response, ParseContext $context): ParseResult
    {
        $counter = new ParseCounter();
        $records = [];
        // Everything before the first card is the frame of the page.
        foreach (array_slice(explode(self::CARD, $response->body), 1) as $card) {
            $entry = $this->entry($card);
            if ($entry === null) {
                $counter->rejected('unreadableEntry');
                continue;
            }
            $counter->valid();
            $records[] = $entry;
        }
        if ($records === []) {
            throw new UnreadableResponse('BACS page without a readable entry');
        }

        return new ParseResult($records, $counter->statistics());
    }

    private function entry(string $card): ?FeedEntry
    {
        if (preg_match(self::DATE, $card, $date) !== 1 || preg_match(self::TITLE, $card, $title) !== 1 || preg_match(self::LINK, $card, $link) !== 1) {
            return null;
        }
        $published = $this->midnight((int) $date[1], $date[2], (int) $date[3]);
        $headline = $this->text->clean($title[1]);
        $address = $this->address(html_entity_decode($link[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($published === null || $headline === '' || $address === null) {
            return null;
        }

        return new FeedEntry($address, $headline, '', $address, $published);
    }

    /** The day of an entry at 00:00 in Switzerland. */
    private function midnight(int $day, string $monthName, int $year): ?UtcInstant
    {
        $month = self::MONTHS[mb_strtolower($monthName)] ?? null;
        if ($month === null || !checkdate($month, $day, $year)) {
            return null;
        }

        return $this->time->parse(sprintf('%04d-%02d-%02dT00:00:00', $year, $month, $day), new \DateTimeZone('Europe/Zurich'));
    }

    /** The address of an entry; the page links its own entries by path. */
    private function address(string $href): ?string
    {
        $href = trim($href);
        if (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
            return self::SITE . $href;
        }

        return preg_match('#^https?://#i', $href) === 1 ? $href : null;
    }
}
