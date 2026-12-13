<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\Item\CatalogTerm;
use CommonSight\Model\Item\NewsMatch;

/** The topic of a message and the words that led to it (Q-NE-04, Q-NE-07). */
final readonly class NewsTopic
{
    /** @param non-empty-list<NewsMatch> $matches */
    public function __construct(
        public CatalogTerm $category,
        public array $matches,
    ) {}
}
