<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Advisory;

use CommonSight\Model\Item\AdvisoryLevel;
use CommonSight\Sdk\News\FeedEntry;

/** A feed entry with the level its issuer gives it, e.g. read from the page of the entry (Q-IT-10). */
final readonly class LeveledEntry
{
    public function __construct(public FeedEntry $entry, public AdvisoryLevel $level) {}
}
