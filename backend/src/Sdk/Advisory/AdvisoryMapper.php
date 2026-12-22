<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Advisory;

use CommonSight\Model\Item\AdvisoryItem;
use CommonSight\Model\Item\Item;
use CommonSight\Model\Item\ItemCommon;
use CommonSight\Sdk\News\FeedEntry;
use CommonSight\Sdk\Source\ItemMapper;
use CommonSight\Sdk\Source\ParseContext;
use CommonSight\Sdk\Source\RecordType;
use CommonSight\Sdk\Text\SafeUrl;

/**
 * Maps a feed entry to an advisory (Q-IT-02): the id of the entry as the issuer gives it (guid or number), otherwise
 * its link; with its level where the source found one (LeveledEntry), and marked as from abroad when it is fetched
 * for another country than the one of its issuer (Q-IT-18). An entry without a headline or without an
 * http(s) link cannot be shown and is left out (Q-IT-08).
 */
final class AdvisoryMapper implements ItemMapper
{
    public function __construct(
        private readonly SafeUrl $url,
        private readonly AdvisoryFeed $feed,
    ) {}

    public function map(object $record, ParseContext $context): ?Item
    {
        $level = null;
        if ($record instanceof LeveledEntry) {
            $level = $record->level;
            $record = $record->entry;
        }
        $record = RecordType::expect($record, FeedEntry::class);
        $url = $this->url->valid($record->link);
        if ($url === null || $record->title === '') {
            return null;
        }

        return new AdvisoryItem(
            new ItemCommon(
                id: $record->id !== '' ? $record->id : $url,
                title: $record->title,
                url: $url,
                source: $this->feed->name,
                time: $record->published,
                lang: 'de',
            ),
            $this->feed->withSummary && $record->description !== '' ? $record->description : null,
            $this->feed->idIsReference && $record->id !== '' ? $record->id : null,
            $level,
            abroad: $context->scope !== $this->feed->country,
        );
    }
}
