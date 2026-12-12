<?php

declare(strict_types=1);

namespace CommonSight\Model\State;

use CommonSight\Model\Value\UtcInstant;

/**
 * What the active sources of a layer say about its rhythm at an assembly (Architecture 4.7): the shortest interval, and
 * the times from which the layer counts as stale (one source late) and as outdated (every source late). All null for a
 * layer without active sources: it is never stale.
 */
final readonly class LayerRhythm
{
    public function __construct(
        public ?int $intervalSec = null,
        public ?UtcInstant $staleAfter = null,
        public ?UtcInstant $outdatedAfter = null,
    ) {}
}
