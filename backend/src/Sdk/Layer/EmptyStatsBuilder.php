<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Layer;

use CommonSight\Model\Stats\EmptyStats;
use CommonSight\Model\Stats\LayerStats;
use CommonSight\Model\Value\UtcInstant;

/** Key figures for layers without their own key figures. */
final class EmptyStatsBuilder implements StatsBuilder
{
    public function build(array $items, UtcInstant $now): LayerStats
    {
        return new EmptyStats();
    }
}
