<?php

declare(strict_types=1);

namespace CommonSight\Model\Item;

/**
 * The level the issuer gives an advisory (Q-IT-02): its rank on the issuer's own scale, 1 to 4 with 4 the highest, and
 * the issuer's own term for it. The scales of different issuers are not converted into each other.
 */
final readonly class AdvisoryLevel implements \JsonSerializable
{
    public const LOWEST = 1;
    public const HIGHEST = 4;

    public function __construct(
        public int $rank,
        /** the issuer's own term, e.g. "Kritikalität 2" or "kritisch"; the view words the rank instead */
        public string $label,
    ) {
        if ($rank < self::LOWEST || $rank > self::HIGHEST || trim($label) === '') {
            throw new \InvalidArgumentException('Advisory level needs a rank from 1 to 4 and a label');
        }
    }

    /** @return array{rank: int, label: string} */
    public function jsonSerialize(): array
    {
        return ['rank' => $this->rank, 'label' => $this->label];
    }
}
