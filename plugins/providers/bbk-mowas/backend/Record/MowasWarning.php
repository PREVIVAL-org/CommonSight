<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Mowas\Record;

use CommonSight\Model\Geometry;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\Mowas\NinaFeed;

/** A message from the mapData.json of a NINA feed, optionally supplemented by its warning area and its texts. */
final readonly class MowasWarning
{
    public function __construct(
        public string $id,
        public int $version,
        public ?string $titleDe,
        public ?UtcInstant $startDate,
        public ?UtcInstant $expiresDate,
        public string $severity,
        public NinaFeed $feed = NinaFeed::Mowas,
        public ?Geometry $geometry = null,
        /** names of the areas, e.g. "Lkr. Kulmbach"; empty until the text detail is known */
        public string $area = '',
        public string $description = '',
        public string $instruction = '',
    ) {}

    public function withGeometry(Geometry $geometry): self
    {
        return new self($this->id, $this->version, $this->titleDe, $this->startDate, $this->expiresDate, $this->severity, $this->feed, $geometry, $this->area, $this->description, $this->instruction);
    }

    public function withText(string $area, string $description, string $instruction): self
    {
        return new self($this->id, $this->version, $this->titleDe, $this->startDate, $this->expiresDate, $this->severity, $this->feed, $this->geometry, $area, $description, $instruction);
    }
}
