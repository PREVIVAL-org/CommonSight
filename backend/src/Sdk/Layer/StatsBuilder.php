<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Layer;

use CommonSight\Model\Item\Item;
use CommonSight\Model\Stats\LayerStats;
use CommonSight\Model\Value\UtcInstant;

/** Determines the layer-specific key figures from the items. */
interface StatsBuilder
{
    /**
     * @param list<Item> $items
     * @param UtcInstant $now time of the assembly, for key figures over a time window
     */
    public function build(array $items, UtcInstant $now): LayerStats;
}
