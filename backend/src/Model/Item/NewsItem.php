<?php

declare(strict_types=1);

namespace CommonSight\Model\Item;

/** Headline from a news feed with topic, the words that led to it, and feed. */
final readonly class NewsItem implements Item
{
    /**
     * @param non-empty-list<NewsMatch> $matches the words that led to the topic, at most 5 (Q-NE-07)
     */
    public function __construct(
        public ItemCommon $common,
        public CatalogTerm $category,
        /** the feed from the catalog newsFeeds; with news plugins its id is the plugin's id */
        public CatalogTerm $feed,
        public array $matches,
    ) {
        if ($matches === [] || count($matches) > 5) {
            throw new \InvalidArgumentException('A news item needs 1 to 5 matches, got ' . count($matches));
        }
    }

    public function common(): ItemCommon
    {
        return $this->common;
    }

    public function withCommon(ItemCommon $common): static
    {
        return new self($common, $this->category, $this->feed, $this->matches);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['kind' => 'news'] + $this->common->toArray() + [
            'category' => $this->category->value,
            'feed' => $this->feed->value,
            'matches' => array_map(static fn(NewsMatch $match): array => $match->jsonSerialize(), $this->matches),
        ];
    }
}
