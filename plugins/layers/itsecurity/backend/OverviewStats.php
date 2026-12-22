<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Model\Item\AdvisoryCategory;
use CommonSight\Model\Stats\LayerStats;
use CommonSight\Model\Value\UtcInstant;

/** The advisories of the authorities of a country in figures, for the situation answer (Q-IT-14). */
final readonly class OverviewStats implements LayerStats
{
    /** @param array<string, int> $categories number of advisories by category */
    public function __construct(
        public int $count,
        /** those of the last 7 days */
        public int $recent,
        /** the highest rank of a level, 1 to 4; null: no advisory has a level */
        public ?int $highest,
        public array $categories,
        public ?UtcInstant $newest,
    ) {}

    /** @return array{overview: array<string, mixed>} */
    public function jsonSerialize(): array
    {
        $categories = [];
        foreach (AdvisoryCategory::cases() as $category) {
            $categories[$category->value] = $this->categories[$category->value] ?? 0;
        }

        return ['overview' => [
            'count' => $this->count,
            'recent' => $this->recent,
            'highest' => $this->highest,
            'categories' => $categories,
            'newest' => $this->newest?->toIso(),
        ]];
    }
}
