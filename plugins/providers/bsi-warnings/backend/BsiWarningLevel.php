<?php

declare(strict_types=1);

namespace CommonSight\Plugin\BsiWarnings;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Item\AdvisoryLevel;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Advisory\LeveledEntry;
use CommonSight\Sdk\News\FeedEntry;
use CommonSight\Sdk\Source\DetailSource;

/**
 * The level of a BSI warning (Q-IT-10): the feed has none, the page of the warning names it as "Kritikalität N" in
 * its block `riskLevel` (checked on 2026-12-20; the PDF of a warning names the colours: 1 Grau, 2 Gelb, 3 Orange).
 * A page without a number from 1 to 4 gives no level; the warning is then shown without one.
 */
final class BsiWarningLevel implements DetailSource
{
    /** Only pages of the BSI itself are fetched, whatever a feed entry links. */
    private const SITE = 'https://www.bsi.bund.de/';
    /** Kept for a page without a level. */
    private const NONE = 0;
    private const LEVEL = '~class="riskLevel"[^>]*>\s*(?:<p[^>]*>)?\s*Kritikalität\s*:?\s*(\d+)\b~u';

    public function cacheName(): string
    {
        return 'bsi-warning-levels';
    }

    /** Link and title: a new version of a warning ("Version 1.1: …") keeps its address, and its level is read again. */
    public function cacheKey(object $record): ?string
    {
        return $record instanceof FeedEntry && $this->request($record) !== null ? hash('sha256', $record->link . '|' . $record->title) : null;
    }

    public function request(object $record): ?HttpRequest
    {
        if (!$record instanceof FeedEntry || $record->link === null || !str_starts_with($record->link, self::SITE)) {
            return null;
        }

        return new HttpRequest($record->link, 'text/html, application/xhtml+xml;q=0.9, */*;q=0.1', 'bsi-warnings');
    }

    public function extract(object $record, HttpResponse $response): array
    {
        $rank = preg_match(self::LEVEL, $response->body, $match) === 1 ? (int) $match[1] : self::NONE;

        // A page that was read and names no level from 1 to 4 is an answer too: kept like a level, not asked every run.
        return ['rank' => self::onScale($rank) ? $rank : self::NONE];
    }

    public function apply(object $record, array $detail): object
    {
        $rank = $detail['rank'] ?? null;
        if (!$record instanceof FeedEntry || !is_int($rank) || !self::onScale($rank)) {
            return $record;
        }

        return new LeveledEntry($record, new AdvisoryLevel($rank, 'Kritikalität ' . $rank));
    }

    private static function onScale(int $rank): bool
    {
        return $rank >= AdvisoryLevel::LOWEST && $rank <= AdvisoryLevel::HIGHEST;
    }

    /** No end of its own: the level is kept for the default time and then read again. */
    public function expiresAt(object $record): ?UtcInstant
    {
        return null;
    }
}
