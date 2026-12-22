<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Model\Item\AdvisoryCategory;
use CommonSight\Model\Item\AdvisoryItem;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Layer\PipelineStep;

/**
 * Tells the general advisories from the country related ones (Q-IT-19): a product has the same vulnerability in
 * every country, but phishing in the name of a tax office or fraud around a bank concerns the country it happens in.
 * An advisory on payment or accounts names the country of its issuer as the one it concerns; the others name none.
 * Runs after the step that gives the categories.
 */
final class CountryRelated implements PipelineStep
{
    /** The categories that concern the country of the issuer. */
    private const LOCAL = [AdvisoryCategory::Payment, AdvisoryCategory::Accounts];

    public function apply(array $items, UtcInstant $now): array
    {
        return array_map(
            static fn($item) => $item instanceof AdvisoryItem && $item->issuedIn !== null && in_array($item->category, self::LOCAL, true)
                ? $item->withAffectedCountry($item->issuedIn)
                : $item,
            $items,
        );
    }
}
