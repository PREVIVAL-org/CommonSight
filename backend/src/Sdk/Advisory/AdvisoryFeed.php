<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Advisory;

use CommonSight\Model\Value\Scope;

/** An advisory feed as its source plugin describes it: its source, the name shown with each advisory, its address and what may be taken from an entry besides headline, link and time. */
final readonly class AdvisoryFeed
{
    public function __construct(
        public string $sourceId,
        /** shown as the source of each advisory, e.g. 'BSI Bürger-CERT' */
        public string $name,
        public string $url,
        /** the country of the issuer; in the other countries its advisories come from abroad (Q-IT-18) */
        public Scope $country,
        /** the description of an entry becomes the short text; false where the terms of the provider do not cover it */
        public bool $withSummary = false,
        /** the id of an entry is the number the issuer gives the advisory */
        public bool $idIsReference = false,
    ) {}
}
