<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\Item\CatalogTerm;
use CommonSight\Model\Item\Item;
use CommonSight\Model\Item\ItemCommon;
use CommonSight\Model\Item\NewsItem;
use CommonSight\Sdk\Source\ItemMapper;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\RecordType;
use CommonSight\Sdk\Text\SafeUrl;

/**
 * Maps a feed entry to a news item with topic and its matches; without a valid link or without a topic it is dropped
 * (Q-NE-03 to -05, -07). The topic is the one decided before (Q-NE-08), otherwise the one of the keywords (Q-NE-04).
 */
final class NewsMapper implements ItemMapper
{
    public function __construct(
        private readonly NewsTopicClassifier $classifier,
        private readonly SafeUrl $url,
        private readonly NewsFeed $feed,
    ) {}

    public function map(object $record, ParseContext $context): ?Item
    {
        if ($record instanceof ClassifiedFeedEntry) {
            // decided before by the language model, or by the keywords in its place (Q-NE-08)
            $topic = $record->topic;
            $record = $record->entry;
        } else {
            $record = RecordType::expect($record, FeedEntry::class);
            $topic = $this->classifier->assign($record->title, $record->description);
        }
        $url = $this->url->valid($record->link);
        if ($url === null || $topic === null || $record->title === '') {
            return null;
        }

        return new NewsItem(
            new ItemCommon(
                id: $this->feed->feed . ':' . ($record->id !== '' ? $record->id : $url),
                title: $record->title,
                url: $url,
                source: $this->feed->name,
                time: $record->published,
                lang: 'de',
            ),
            $topic->category,
            new CatalogTerm($this->feed->feed),
            $topic->matches,
        );
    }
}
