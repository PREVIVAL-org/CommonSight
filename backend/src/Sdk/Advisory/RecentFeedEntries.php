<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Advisory;

use CommonSight\Model\Http\HttpResponse;
use CommonSight\Sdk\News\FeedEntry;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\ParseResult;
use CommonSight\Sdk\Source\SourceParser;

/**
 * Keeps of a feed only the entries within a time window, so that what follows (e.g. one request per entry for its
 * level, Q-IT-10) is done only for entries the layer shows. An entry without a time is not kept: the layer drops it too.
 */
final class RecentFeedEntries implements SourceParser
{
    public function __construct(private readonly SourceParser $feed, private readonly int $maxAgeSec) {}

    public function parse(HttpResponse $response, ParseContext $context): ParseResult
    {
        $result = $this->feed->parse($response, $context);
        $oldest = $context->now->plusSeconds(-$this->maxAgeSec);
        $recent = array_values(array_filter(
            $result->records,
            static fn(object $record): bool => $record instanceof FeedEntry && $record->published !== null && !$record->published->isBefore($oldest),
        ));

        return new ParseResult($recent, $result->statistics, $result->sourceUpdatedAt);
    }
}
