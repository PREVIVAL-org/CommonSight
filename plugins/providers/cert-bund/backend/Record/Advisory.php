<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertBund\Record;

use CommonSight\Model\Value\UtcInstant;

/** An advisory as the CERT-Bund interface lists it; empty texts and a missing time where the entry has none. */
final readonly class Advisory
{
    public function __construct(
        /** the number of the advisory, e.g. WID-SEC-2026-5413 */
        public string $name,
        public string $title,
        /** niedrig, mittel, hoch or kritisch */
        public string $classification,
        /** when it was published or last updated */
        public ?UtcInstant $published,
        /** the short text of its CSAF document (Q-IT-16); the list has none */
        public ?string $summary = null,
    ) {}

    public function withSummary(string $summary): self
    {
        return new self($this->name, $this->title, $this->classification, $this->published, $summary);
    }
}
