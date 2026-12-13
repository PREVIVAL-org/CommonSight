<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\PluginStore;

/**
 * What the language model said about the notices of a feed (Q-NE-10): its answer per notice, also "no topic", for 7
 * days, and how often a notice got no valid answer. A notice is known by its id, title and description: a changed text
 * is a new notice.
 */
final class NewsTopicMemory
{
    public const MAX_ATTEMPTS = 3;
    private const KEEP_SEC = 7 * 86400;
    private const ANSWERS = 'topic-answers';
    private const ATTEMPTS = 'topic-attempts';

    /**
     * @param array<string, array{at: int, topic: string, words: list<string>}> $answers
     * @param array<string, array{at: int, count: int}> $attempts
     */
    private function __construct(private readonly PluginStore $store, private array $answers, private array $attempts) {}

    /** A memory without kept answers, for a run whose store cannot be read (Q-NE-10.AC07). */
    public static function empty(PluginStore $store): self
    {
        return new self($store, [], []);
    }

    /** The memory as of $now: what is 7 days old or older is forgotten. */
    public static function load(PluginStore $store, UtcInstant $now): self
    {
        $answers = [];
        foreach (self::fresh($store->read(self::ANSWERS), $now) as $key => [$at, $entry]) {
            if (is_string($entry['topic'] ?? null) && is_array($entry['words'] ?? null)) {
                $answers[$key] = ['at' => $at, 'topic' => $entry['topic'], 'words' => array_values(array_filter($entry['words'], 'is_string'))];
            }
        }
        $attempts = [];
        foreach (self::fresh($store->read(self::ATTEMPTS), $now) as $key => [$at, $entry]) {
            if (is_int($entry['count'] ?? null)) {
                $attempts[$key] = ['at' => $at, 'count' => $entry['count']];
            }
        }

        return new self($store, $answers, $attempts);
    }

    /**
     * The entries of a stored map that are younger than 7 days, with the time they were written.
     *
     * @return array<string, array{int, array<mixed>}>
     */
    private static function fresh(?string $json, UtcInstant $now): array
    {
        $fresh = [];
        foreach (self::decoded($json) as $key => $entry) {
            $at = self::freshAt($entry, $now);
            if ($at !== null && is_array($entry)) {
                $fresh[(string) $key] = [$at, $entry];
            }
        }

        return $fresh;
    }

    /** When the entry was written, or null if it is not one or 7 days old or older. */
    private static function freshAt(mixed $entry, UtcInstant $now): ?int
    {
        $at = is_array($entry) ? ($entry['at'] ?? null) : null;

        return is_int($at) && $now->timestamp - $at < self::KEEP_SEC ? $at : null;
    }

    public static function key(FeedEntry $entry): string
    {
        return sha1($entry->id . "\0" . $entry->title . "\0" . $entry->description);
    }

    /** @return array{topic: string, words: list<string>}|null the kept answer */
    public function answer(string $key): ?array
    {
        $entry = $this->answers[$key] ?? null;

        return $entry === null ? null : ['topic' => $entry['topic'], 'words' => $entry['words']];
    }

    /** Whether the notice got no valid answer often enough to stay with the keywords. */
    public function givenUp(string $key): bool
    {
        return ($this->attempts[$key]['count'] ?? 0) >= self::MAX_ATTEMPTS;
    }

    /** @param list<string> $words */
    public function remember(string $key, string $topic, array $words, UtcInstant $now): void
    {
        $this->answers[$key] = ['at' => $now->timestamp, 'topic' => $topic, 'words' => $words];
        unset($this->attempts[$key]);
    }

    /** The answer lacked the notice or was invalid for it. */
    public function missed(string $key, UtcInstant $now): void
    {
        $this->attempts[$key] = ['at' => $this->attempts[$key]['at'] ?? $now->timestamp, 'count' => ($this->attempts[$key]['count'] ?? 0) + 1];
    }

    public function save(): void
    {
        $this->store->write(self::ANSWERS, json_encode($this->answers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), self::KEEP_SEC);
        $this->store->write(self::ATTEMPTS, json_encode($this->attempts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), self::KEEP_SEC);
    }

    /** @return array<mixed> */
    private static function decoded(?string $json): array
    {
        $decoded = $json === null ? null : json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
