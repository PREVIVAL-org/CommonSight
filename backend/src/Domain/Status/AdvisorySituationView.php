<?php

declare(strict_types=1);

namespace CommonSight\Domain\Status;

use CommonSight\Domain\Schedule\StalenessPolicy;
use CommonSight\Model\Decoded;
use CommonSight\Model\FeedStatus;
use CommonSight\Model\Item\AdvisoryCategory;
use CommonSight\Model\State\LayerState;
use CommonSight\Model\Value\UtcInstant;

/**
 * The block of the situation answer on IT security (Q-IT-15): the key figures of the advisories of all countries
 * together, because a vulnerability is not regional. A country counts while its layer is current, by the rules of the
 * situation level; one that does not count, or rests on a part of its sources, marks the block incomplete. Without
 * any country the figures are null: unknown, not zero.
 *
 * `level` is the PREVCON level of IT security (Q-IT-17, E-08): the highest rank among the advisories on the scale of the
 * countries, 1 without any rank; never 5, because the extra step of a country comes from the share of its regions.
 */
final class AdvisorySituationView
{
    private const LOWEST_LEVEL = 1;
    private const HIGHEST_LEVEL = 4;

    public function __construct(private readonly StalenessPolicy $staleness) {}

    /**
     * @param list<array{?LayerState, ?Decoded}> $countries per country the state of the layer and stats.overview of its snapshot
     * @return array<string, mixed>
     */
    public function block(array $countries, UtcInstant $now): array
    {
        $counted = 0;
        $incomplete = false;
        $count = 0;
        $recent = 0;
        $highest = null;
        $newest = null;
        $categories = array_fill_keys(array_map(static fn(AdvisoryCategory $c): string => $c->value, AdvisoryCategory::cases()), 0);
        foreach ($countries as [$state, $overview]) {
            if ($overview === null || !$this->counts($state, $now)) {
                $incomplete = true;
                continue;
            }
            $counted++;
            $incomplete = $incomplete || $state?->status === FeedStatus::Partial || $this->staleness->isStale($state, $now);
            $count += $overview->get('count')->int() ?? 0;
            $recent += $overview->get('recent')->int() ?? 0;
            $highest = max($highest ?? 0, $overview->get('highest')->int() ?? 0) ?: null;
            $newest = max($newest ?? '', $overview->get('newest')->string() ?? '') ?: null;
            foreach (array_keys($categories) as $category) {
                $categories[$category] += $overview->get('categories', $category)->int() ?? 0;
            }
        }
        if ($counted === 0) {
            return ['level' => null, 'count' => null, 'recent' => null, 'highest' => null, 'categories' => null, 'newest' => null, 'incomplete' => false];
        }

        return ['level' => self::level($highest), 'count' => $count, 'recent' => $recent, 'highest' => $highest, 'categories' => $categories, 'newest' => $newest, 'incomplete' => $incomplete];
    }

    /** Rank 1 to 4 is level 1 to 4; without any rank the level is 1 (Q-IT-17). */
    private static function level(?int $highest): int
    {
        return max(self::LOWEST_LEVEL, min(self::HIGHEST_LEVEL, $highest ?? self::LOWEST_LEVEL));
    }

    private function counts(?LayerState $state, UtcInstant $now): bool
    {
        $status = $state !== null && $state->hasSnapshot() ? $state->status : null;

        return !$this->staleness->isOutdated($state, $now) && ($status === FeedStatus::Ok || $status === FeedStatus::Partial);
    }
}
