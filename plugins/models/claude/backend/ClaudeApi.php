<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ClaudeModel;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Http\RequestBody;
use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Sdk\LanguageModel\ModelApi;

/**
 * A question as one request to the Messages API: the instruction as system prompt, the input as the user's message,
 * the schema as structured output, without thinking (a short task; it would only cost time and tokens). The key goes
 * only into the secret header x-api-key.
 */
final class ClaudeApi implements ModelApi
{
    private const URL = 'https://api.anthropic.com/v1/messages';
    private const VERSION = '2023-06-01';

    public function __construct(private readonly string $apiKey, private readonly string $model) {}

    public function request(ModelQuestion $question): HttpRequest
    {
        $body = [
            'model' => $this->model,
            'max_tokens' => $question->maxAnswerTokens,
            'system' => $question->instruction,
            'messages' => [['role' => 'user', 'content' => $question->input]],
            'thinking' => ['type' => 'disabled'],
            'output_config' => ['format' => ['type' => 'json_schema', 'schema' => $question->schema]],
        ];

        return (new HttpRequest(self::URL, 'application/json', 'language-model'))
            ->withBody(RequestBody::json(json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))
            ->withHeader('anthropic-version', self::VERSION)
            ->withSecretHeader('x-api-key', $this->apiKey);
    }

    public function read(HttpResponse $response): ModelAnswer
    {
        $message = json_decode($response->body, true);
        if (!is_array($message)) {
            return ModelAnswer::unavailable('the response of the API is no JSON');
        }
        // The stop reason comes first: a refused or cut-off answer must not be read as one.
        $stop = is_string($message['stop_reason'] ?? null) ? $message['stop_reason'] : 'none';
        if ($stop === 'refusal') {
            $category = is_array($message['stop_details'] ?? null) && is_string($message['stop_details']['category'] ?? null) ? ' (' . $message['stop_details']['category'] . ')' : '';

            return ModelAnswer::unavailable('refusal' . $category);
        }
        if ($stop !== 'end_turn') {
            return ModelAnswer::unavailable($stop === 'max_tokens' ? 'cut off: the answer reached max_tokens' : 'stopped: ' . $stop);
        }
        $data = json_decode($this->text($message), true);

        return is_array($data) ? ModelAnswer::answered($data) : ModelAnswer::unavailable('the answer is no JSON object');
    }

    /** @param array<mixed> $message */
    private function text(array $message): string
    {
        $text = '';
        foreach (is_array($message['content'] ?? null) ? $message['content'] : [] as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $text .= $block['text'];
            }
        }

        return $text;
    }
}
