<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Port\LanguageModel;

/**
 * Language model for the news tests: answers the topic question per notice by its title, as the test sets it, and
 * records which titles every request carried. A title without an answer is left out of the answer.
 */
final class ScriptedLanguageModel implements LanguageModel
{
    /** @var list<list<string>> the titles of every request, in order */
    public array $sent = [];
    /** @var list<ModelQuestion> */
    public array $questions = [];
    /** @var array<string, array{string, list<string>}> title -> topic, words */
    private array $verdicts = [];
    private ?string $failure = null;

    public function __construct(private readonly bool $configured = true) {}

    /** @param list<string> $words */
    public function answers(string $title, string $topic, array $words = []): self
    {
        $this->verdicts[$title] = [$topic, $words];

        return $this;
    }

    public function forget(string $title): self
    {
        unset($this->verdicts[$title]);

        return $this;
    }

    /** Every request fails as a whole with this cause; null: the model answers again. */
    public function failsWith(?string $cause): self
    {
        $this->failure = $cause;

        return $this;
    }

    public function configured(): bool
    {
        return $this->configured;
    }

    public function ask(ModelQuestion $question): ModelAnswer
    {
        $this->questions[] = $question;
        /** @var array{notices: list<array{n: int, title: string, description: string}>} $input */
        $input = json_decode($question->input, true, 512, JSON_THROW_ON_ERROR);
        $this->sent[] = array_map(static fn(array $notice): string => $notice['title'], $input['notices']);
        if ($this->failure !== null) {
            return ModelAnswer::unavailable($this->failure);
        }
        $notices = [];
        foreach ($input['notices'] as $notice) {
            if (isset($this->verdicts[$notice['title']])) {
                [$topic, $words] = $this->verdicts[$notice['title']];
                $notices[] = ['n' => $notice['n'], 'topic' => $topic, 'words' => $words];
            }
        }

        return ModelAnswer::answered(['notices' => $notices]);
    }

    /** @return list<string> every title sent, over all requests */
    public function allSent(): array
    {
        return array_merge([], ...$this->sent);
    }
}
