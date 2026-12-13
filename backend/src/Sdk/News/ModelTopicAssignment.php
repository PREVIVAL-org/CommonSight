<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\Item\CatalogTerm;
use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\LanguageModel;
use CommonSight\Port\PluginStore;
use CommonSight\Sdk\Plugin\Diagnostic;
use CommonSight\Sdk\Plugin\PluginEnvironment;
use CommonSight\Sdk\Source\RecordStep;
use CommonSight\Sdk\Text\SafeUrl;

/**
 * Assigns the notices of a feed to their topics with the language model (Q-NE-08 to Q-NE-11), before they are mapped.
 * Every notice is asked once and its answer kept (Q-NE-10); at most 25 per request, newest first (Q-NE-11). A notice
 * the model gives no valid answer for keeps its keywords (Q-NE-04): the mapper assigns those itself. Without a
 * configured model nothing changes. If the kept answers cannot be read or written, the notices are still delivered with
 * the topics of this run; only the keeping is lost (Q-NE-10.AC07).
 */
final class ModelTopicAssignment implements RecordStep
{
    public const ALL = 'all';
    public const KEYWORD_MATCHES = 'keywordMatches';
    private const MAX_PER_REQUEST = 25;
    /** Notices older than this are dropped by the layer anyway (Q-NE-03). */
    private const WINDOW_SEC = 72 * 3600;

    public function __construct(
        private readonly LanguageModel $model,
        private readonly PluginStore $store,
        /** self::ALL or self::KEYWORD_MATCHES (layers.news.settings.modelScope) */
        private readonly string $scope,
        private readonly NewsTopicClassifier $keywords = new NewsTopicClassifier(),
        private readonly NewsTopicPrompt $prompt = new NewsTopicPrompt(),
        private readonly NewsWords $words = new NewsWords(),
        private readonly SafeUrl $url = new SafeUrl(),
    ) {}

    /** The step of a news source, with the model of the core and the choice of the news layer. */
    public static function of(PluginEnvironment $environment): self
    {
        try {
            $scope = $environment->languageModel->configured() ? $environment->layerSettings->choice('modelScope') : self::ALL;
        } catch (\OutOfBoundsException) {
            $scope = self::ALL; // an environment without the settings of the news layer: the default of Q-NE-11.AC04
        }

        return new self($environment->languageModel, $environment->store, $scope);
    }

    public function apply(array $records, UtcInstant $now): array
    {
        if (!$this->model->configured()) {
            return [$records, []];
        }
        $diagnostics = [];
        try {
            $memory = NewsTopicMemory::load($this->store, $now);
        } catch (\RuntimeException $e) {
            $diagnostics[] = $this->memoryFailed($e);
            $memory = NewsTopicMemory::empty($this->store);
        }
        [$decided, $candidates] = $this->sort($records, $memory, $now);
        $asked = $this->newest($candidates);
        if ($asked !== []) {
            $decided += $this->asked($asked, $this->model->ask($this->prompt->question(array_values($asked))), $memory, $now);
        }
        if ($diagnostics === []) { // after a failed read, saving would overwrite the answers kept so far
            try {
                $memory->save();
            } catch (\RuntimeException $e) {
                $diagnostics[] = $this->memoryFailed($e);
            }
        }

        $result = [];
        foreach ($records as $index => $record) {
            $result[] = $record instanceof FeedEntry && array_key_exists($index, $decided) ? new ClassifiedFeedEntry($record, $decided[$index]) : $record;
        }

        return [$result, $diagnostics];
    }

    private function memoryFailed(\RuntimeException $e): Diagnostic
    {
        return new Diagnostic('warning', 'news.topicMemoryFailed', ['reason' => $e->getMessage()]);
    }

    /**
     * Which notices are decided without a request (kept answer; not a keyword candidate) and which are to be asked.
     * Notices given up on, or outside the window, stay undecided: the mapper assigns them by keyword.
     *
     * @param list<object> $records
     * @return array{array<int, ?NewsTopic>, array<int, FeedEntry>}
     */
    private function sort(array $records, NewsTopicMemory $memory, UtcInstant $now): array
    {
        $decided = [];
        $candidates = [];
        foreach ($records as $index => $record) {
            if (!$record instanceof FeedEntry || !$this->eligible($record, $now)) {
                continue;
            }
            $key = NewsTopicMemory::key($record);
            $kept = $memory->answer($key);
            if ($kept !== null) {
                $topic = $this->judged($record, $kept['topic'], $kept['words']);
                if ($topic !== false) {
                    $decided[$index] = $topic;
                    continue;
                }
            }
            if ($memory->givenUp($key)) {
                continue;
            }
            if ($this->scope === self::KEYWORD_MATCHES && $this->keywords->assign($record->title, $record->description) === null) {
                $decided[$index] = null;
                continue;
            }
            $candidates[$index] = $record;
        }

        return [$decided, $candidates];
    }

    /**
     * @param array<int, FeedEntry> $candidates
     * @return array<int, FeedEntry> the newest, at most 25, by their index
     */
    private function newest(array $candidates): array
    {
        uasort($candidates, static fn(FeedEntry $a, FeedEntry $b): int => ($b->published->timestamp ?? 0) <=> ($a->published->timestamp ?? 0));

        return array_slice($candidates, 0, self::MAX_PER_REQUEST, true);
    }

    /**
     * The topics the answer gives; a notice it lacks or is invalid for is counted as missed and stays undecided.
     *
     * @param array<int, FeedEntry> $asked by index, numbered in this order in the question
     * @return array<int, ?NewsTopic>
     */
    private function asked(array $asked, ModelAnswer $answer, NewsTopicMemory $memory, UtcInstant $now): array
    {
        if (!$answer->available()) {
            return []; // a failed request does not count against the notices (Q-NE-10.AC05)
        }
        $verdicts = $this->verdicts($answer->data);
        $decided = [];
        foreach (array_keys($asked) as $n => $index) {
            $entry = $asked[$index];
            $key = NewsTopicMemory::key($entry);
            $verdict = $verdicts[$n] ?? null;
            $topic = $verdict === null ? false : $this->judged($entry, $verdict['topic'], $verdict['words']);
            if ($topic === false || $verdict === null) {
                $memory->missed($key, $now);
                continue;
            }
            $memory->remember($key, $verdict['topic'], $verdict['words'], $now);
            $decided[$index] = $topic;
        }

        return $decided;
    }

    /**
     * @param array<mixed> $data
     * @return array<int, array{topic: string, words: list<string>}> by the number of the notice
     */
    private function verdicts(array $data): array
    {
        $verdicts = [];
        foreach (is_array($data['notices'] ?? null) ? $data['notices'] : [] as $notice) {
            if (is_array($notice) && is_int($notice['n'] ?? null) && is_string($notice['topic'] ?? null) && is_array($notice['words'] ?? null)) {
                $verdicts[$notice['n']] = ['topic' => $notice['topic'], 'words' => array_values(array_filter($notice['words'], 'is_string'))];
            }
        }

        return $verdicts;
    }

    /**
     * The topic of an answer: null for "no topic", false for an answer that is invalid for the notice (unknown topic,
     * or none of its words occurs in the text, Q-NE-07.AC10).
     *
     * @param list<string> $words
     */
    private function judged(FeedEntry $entry, string $topic, array $words): NewsTopic|false|null
    {
        if ($topic === NewsTopicPrompt::NONE) {
            return null;
        }
        if (!in_array($topic, NewsTopicPrompt::TOPICS, true)) {
            return false;
        }
        $matches = $this->words->matching($entry->title, $entry->description, $words);

        return $matches === [] ? false : new NewsTopic(new CatalogTerm($topic), $matches);
    }

    /** Only notices that can become an item are worth a question: a title, a valid link, not older than 72 hours. */
    private function eligible(FeedEntry $entry, UtcInstant $now): bool
    {
        return $entry->title !== ''
            && $this->url->valid($entry->link) !== null
            && ($entry->published === null || $now->timestamp - $entry->published->timestamp <= self::WINDOW_SEC);
    }
}
