<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Mowas;

use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Source\DetailEnrichment;
use CommonSight\Sdk\Source\RecordStep;

/**
 * The second detail of a NINA message, its area names and texts: a source has one detail of its own (the warning
 * area), so this one runs as the step over all records, with the same enrichment and its own cache.
 */
final class MowasTextStep implements RecordStep
{
    public function __construct(private readonly DetailEnrichment $details, private readonly MowasTextDetail $detail) {}

    public function apply(array $records, UtcInstant $now): array
    {
        return $this->details->enrich($this->detail, $records, $now);
    }
}
