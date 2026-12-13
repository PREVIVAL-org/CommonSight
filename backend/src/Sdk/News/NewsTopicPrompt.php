<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\LanguageModel\ModelQuestion;

/**
 * The question to the language model for the topics of the notices of a feed (Q-NE-08, Q-NE-09): the definitions of
 * the topics word for word as approved, the notices numbered as JSON, and the form of the answer.
 */
final class NewsTopicPrompt
{
    /** Q-NE-09 as approved on 2026-12-13; a change here is a change of the requirement. */
    public const DEFINITIONS = '**Infrastruktur**: outages of supply (power, gas, water, heating), transport and communication; attacks on infrastructure (sabotage, drones over facilities); cyberattacks, also without outage; industrial accidents (explosion, fire, release of substances). Not: ordinary traffic disruptions (congestion, construction, single delays). **Unwetter**: severe weather and natural hazards in DE, AT or CH (storm, heavy rain, flood, low water with consequences, snow, black ice including accidents caused by it, heat, drought, forest fire, avalanche, earthquake, landslide). **Konflikte**: wars and armed conflicts everywhere, including attacks on civilian targets and infrastructure in a war; major terror attacks; severe violent crimes in DE, AT or CH (shootings, stabbings, rampages), not trials or verdicts; politics about a war only when it changes the situation (ceasefire, negotiations, military aid), not sanctions, sport bans or statements. Events outside DE, AT and CH other than wars count only with consequences for DE, AT or CH. Everything else: no topic';

    /** The answers of the model and the topics (catalog terms) they stand for; `none` is no topic. */
    public const TOPICS = ['infrastructure', 'weather', 'conflict'];
    public const NONE = 'none';

    private const INSTRUCTION = <<<'TEXT'
        You sort headlines of public broadcasters in Germany (DE), Austria (AT) and Switzerland (CH) into topics for a
        situation overview. Judge every notice only by its title and description.

        The topics:
        %s

        Answer for every notice of the input, with its number `n`:
        - `topic`: `infrastructure` for Infrastruktur, `weather` for Unwetter, `conflict` for Konflikte, or `none` when no
          topic fits.
        - `words`: the words of the title or description that decided the topic, written exactly as in the text, whole
          words only, at most 5; an empty list for `none`.
        TEXT;

    /** Room for the answers of 25 notices with their words. */
    private const MAX_ANSWER_TOKENS = 4096;

    /** @param list<FeedEntry> $entries numbered in this order */
    public function question(array $entries): ModelQuestion
    {
        $notices = [];
        foreach ($entries as $n => $entry) {
            $notices[] = ['n' => $n, 'title' => $entry->title, 'description' => $entry->description];
        }

        return new ModelQuestion(
            sprintf(self::INSTRUCTION, self::DEFINITIONS),
            json_encode(['notices' => $notices], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            self::schema(),
            self::MAX_ANSWER_TOKENS,
        );
    }

    /**
     * The topic is a free string in the schema: an unknown topic must cost only its notice (Q-NE-08.AC05), while a
     * schema violation would cost the whole answer.
     *
     * @return array<string, mixed>
     */
    private static function schema(): array
    {
        $notice = [
            'type' => 'object',
            'properties' => [
                'n' => ['type' => 'integer'],
                'topic' => ['type' => 'string'],
                'words' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
            'required' => ['n', 'topic', 'words'],
            'additionalProperties' => false,
        ];

        return [
            'type' => 'object',
            'properties' => ['notices' => ['type' => 'array', 'items' => $notice]],
            'required' => ['notices'],
            'additionalProperties' => false,
        ];
    }
}
