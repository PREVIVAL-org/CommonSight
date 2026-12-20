<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertBund\Record;

use CommonSight\Model\Value\UtcInstant;

/** One page of the list of advisories, newest first. */
final readonly class AdvisoryPage
{
    /** @param list<Advisory> $advisories */
    public function __construct(
        public array $advisories,
        /** the time of its oldest entry; null for a page without a dated entry */
        public ?UtcInstant $oldest,
        /** no page follows */
        public bool $last,
    ) {}
}
