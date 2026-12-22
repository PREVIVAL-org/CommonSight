<?php

declare(strict_types=1);

namespace CommonSight\Model\Item;

use CommonSight\Model\Value\Scope;

/** Advisory of an authority, e.g. on IT security (Q-IT-02): headline and link, with the source's short text, number and level where it has them; no location. A delivered advisory has a category. */
final readonly class AdvisoryItem implements Item
{
    public function __construct(
        public ItemCommon $common,
        /** short text of the source, plain text (D-14) */
        public ?string $summary = null,
        /** the number the issuer gives the advisory, e.g. WID-TW-2026-0413 */
        public ?string $reference = null,
        /** the level the issuer gives the advisory, on its own scale */
        public ?AdvisoryLevel $level = null,
        /** what of a private person it concerns; set by the layer, which delivers no advisory without one (Q-IT-13) */
        public ?AdvisoryCategory $category = null,
        /**
         * the country of the issuer (Q-IT-18); the layer counts an advisory only there (Q-IT-14) and names it as the
         * country a country related advisory concerns (Q-IT-19). The snapshot does not carry it
         */
        public ?Scope $issuedIn = null,
        /** the country the advisory concerns where it is not general; set by the layer (Q-IT-19) */
        public ?Scope $affectedCountry = null,
    ) {
        if ($summary === '' || $reference === '') {
            throw new \InvalidArgumentException('Advisory with an empty summary or reference: ' . $common->id);
        }
    }

    public function common(): ItemCommon
    {
        return $this->common;
    }

    public function withCommon(ItemCommon $common): static
    {
        return new self($common, $this->summary, $this->reference, $this->level, $this->category, $this->issuedIn, $this->affectedCountry);
    }

    public function withCategory(AdvisoryCategory $category): self
    {
        return new self($this->common, $this->summary, $this->reference, $this->level, $category, $this->issuedIn, $this->affectedCountry);
    }

    public function withAffectedCountry(Scope $country): self
    {
        return new self($this->common, $this->summary, $this->reference, $this->level, $this->category, $this->issuedIn, $country);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $data = ['kind' => 'advisory'] + $this->common->toArray();
        if ($this->summary !== null) {
            $data['summary'] = $this->summary;
        }
        if ($this->reference !== null) {
            $data['reference'] = $this->reference;
        }
        if ($this->category !== null) {
            $data['category'] = $this->category->value;
        }
        if ($this->level !== null) {
            $data['level'] = $this->level->jsonSerialize();
        }
        if ($this->affectedCountry !== null) {
            $data['affectedCountry'] = $this->affectedCountry->value;
        }

        return $data;
    }
}
