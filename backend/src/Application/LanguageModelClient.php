<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Domain\LanguageModel\SchemaCheck;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Http\HttpFailure;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Port\Clock;
use CommonSight\Port\HttpClient;
use CommonSight\Port\LanguageModel;
use CommonSight\Port\LanguageModelStateStore;
use CommonSight\Port\Logger;
use CommonSight\Sdk\LanguageModel\ModelApi;

/**
 * The language model of the configuration (F-21, F-22): sends a question through the HTTP client of the core in the form
 * of its API, keeps the limit of the day, checks the answer against the asked schema and records success and failure for
 * the notification (F-23). Any failure is "not available" for the asking plugin; the log names the cause, never access
 * data or the texts asked about.
 *
 * After a failed request the rest of the run does without the model: the next question would most likely fail the same
 * way, and every timeout costs the run its time.
 */
final class LanguageModelClient implements LanguageModel
{
    /** Requests of this client are marked with this source id: the timeout of the model applies to them (F-22). */
    public const SOURCE_ID = 'language-model';

    private ?string $failedInThisRun = null;

    public function __construct(
        /** null: no language model configured */
        private readonly ?ModelApi $api,
        /** API and model as configured, e.g. claude://claude-haiku-5-5; names the model in logs */
        private readonly string $label,
        private readonly HttpClient $http,
        private readonly LanguageModelStateStore $state,
        private readonly Clock $clock,
        private readonly Logger $log,
        private readonly int $maxRequestsPerDay,
        private readonly SchemaCheck $schema = new SchemaCheck(),
    ) {}

    public function configured(): bool
    {
        return $this->api !== null;
    }

    public function ask(ModelQuestion $question): ModelAnswer
    {
        if ($this->api === null) {
            return ModelAnswer::unavailable('no language model configured');
        }
        if ($this->failedInThisRun !== null) {
            return ModelAnswer::unavailable($this->failedInThisRun);
        }
        // Any failure is "not available", never an exception (F-21): also one of the state file or of the API plugin.
        try {
            return $this->askNow($this->api, $question);
        } catch (\RuntimeException|\JsonException $e) {
            $cause = 'internal error: ' . $e->getMessage();
            $this->failedInThisRun = $cause;
            $this->log->log('warning', 'languageModel.unavailable', ['model' => $this->label, 'cause' => $cause]);

            return ModelAnswer::unavailable($cause);
        }
    }

    private function askNow(ModelApi $api, ModelQuestion $question): ModelAnswer
    {
        $now = $this->clock->now();
        $state = $this->state->read();
        if ($state->requestsOn($now) >= $this->maxRequestsPerDay) {
            return $this->failed(sprintf('limit reached: %d requests per UTC day (languageModel.maxRequestsPerDay)', $this->maxRequestsPerDay));
        }
        // Counted before it is sent: a request that never returns still costs.
        $this->state->write($state->counted($now));
        $response = $this->http->fetchAll([$api->request($question)])[0] ?? null;
        if ($response instanceof HttpFailure && $response->kind === FailureKind::BudgetExhausted) {
            // The run is out of time, not the model out of order: no failure of the model (F-23), the rest of the run does without.
            $this->failedInThisRun = $response->kind->value . ': ' . $response->reason;

            return ModelAnswer::unavailable($this->failedInThisRun);
        }
        $answer = $this->answer($api, $question, $response);
        if (!$answer->available()) {
            return $this->failed($answer->cause ?? 'unknown');
        }
        $this->state->write($this->state->read()->succeeded($now));

        return $answer;
    }

    private function answer(ModelApi $api, ModelQuestion $question, HttpResponse|HttpFailure|null $response): ModelAnswer
    {
        if ($response === null) {
            return ModelAnswer::unavailable('no response');
        }
        if ($response instanceof HttpFailure) {
            return ModelAnswer::unavailable($response->kind->value . ': ' . $response->reason);
        }
        $answer = $api->read($response);
        if ($answer->available() && !$this->schema->matches($answer->data, $question->schema)) {
            return ModelAnswer::unavailable('the answer does not match the schema of the question');
        }

        return $answer;
    }

    private function failed(string $cause): ModelAnswer
    {
        $this->failedInThisRun = $cause;
        $this->state->write($this->state->read()->failed($cause));
        $this->log->log('warning', 'languageModel.unavailable', ['model' => $this->label, 'cause' => $cause]);

        return ModelAnswer::unavailable($cause);
    }
}
