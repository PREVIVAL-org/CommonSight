<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

/** A feed entry whose topic was decided before mapping (Q-NE-08): by the language model, or by the keywords instead. */
final readonly class ClassifiedFeedEntry
{
    public function __construct(
        public FeedEntry $entry,
        /** null: no topic, the notice is dropped */
        public ?NewsTopic $topic,
    ) {}
}
