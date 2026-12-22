<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Model\Item\AdvisoryItem;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Layer\StatsBuilder;

/**
 * Counts the delivered advisories of the authorities of the country itself: all, those of the last 7 days, by category,
 * with the highest level and the latest time (Q-IT-14). Those of the authorities of another country are counted there,
 * so that the figures of the countries add up without counting an advisory three times (Q-IT-15, Q-IT-18).
 */
final class OverviewStatsBuilder implements StatsBuilder
{
    private const RECENT_SEC = 7 * 86400;

    public function __construct(private readonly Scope $country) {}

    public function build(array $items, UtcInstant $now): OverviewStats
    {
        $since = $now->plusSeconds(-self::RECENT_SEC);
        $count = 0;
        $recent = 0;
        $highest = null;
        $categories = [];
        $newest = null;
        foreach ($items as $item) {
            if (!$item instanceof AdvisoryItem || ($item->issuedIn !== null && $item->issuedIn !== $this->country)) {
                continue;
            }
            $count++;
            $time = $item->common->time;
            if ($time !== null && !$time->isBefore($since)) {
                $recent++;
            }
            if ($time !== null && ($newest === null || $time->isAfter($newest))) {
                $newest = $time;
            }
            $highest = max($highest ?? 0, $item->level->rank ?? 0) ?: null;
            if ($item->category !== null) {
                $categories[$item->category->value] = ($categories[$item->category->value] ?? 0) + 1;
            }
        }

        return new OverviewStats($count, $recent, $highest, $categories, $newest);
    }
}
