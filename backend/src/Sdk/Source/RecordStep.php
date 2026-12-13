<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Source;

use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Plugin\Diagnostic;

/**
 * Works on all records of a run at once, between parser and mapper: for what needs the whole list, e.g. one question to
 * the language model for all notices of a feed (Q-NE-08). Must not fail the run: whatever goes wrong, it returns records
 * the mapper can map, and reports what went wrong as diagnostics.
 */
interface RecordStep
{
    /**
     * @param list<object> $records
     * @return array{list<object>, list<Diagnostic>} the records for the mapper, and what belongs in the log
     */
    public function apply(array $records, UtcInstant $now): array;
}
