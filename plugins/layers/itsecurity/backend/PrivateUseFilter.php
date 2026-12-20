<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Model\Item\AdvisoryItem;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Layer\PipelineStep;

/**
 * Gives every advisory the category of its title and leaves out those without one: the view is for private persons,
 * and an advisory on software that companies run tells them nothing (Q-IT-12, Q-IT-13).
 */
final class PrivateUseFilter implements PipelineStep
{
    public function __construct(private readonly CategoryKeywords $keywords) {}

    public function apply(array $items, UtcInstant $now): array
    {
        $kept = [];
        foreach ($items as $item) {
            $category = $item instanceof AdvisoryItem ? $this->keywords->categoryOf($item->common->title) : null;
            if ($item instanceof AdvisoryItem && $category !== null) {
                $kept[] = $item->withCategory($category);
            }
        }

        return $kept;
    }
}
