<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ClaudeModel\Tests;

use CommonSight\Application\LanguageModelClient;
use CommonSight\Model\Decoded;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\LanguageModel\LanguageModelState;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\ClaudeModel\ClaudeApiFactory;
use CommonSight\Sdk\LanguageModel\ModelApi;
use CommonSight\Sdk\LanguageModel\ModelApiEnvironment;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\FakeClock;
use CommonSight\Tests\Support\InMemoryLanguageModelState;
use CommonSight\Tests\Support\ScriptedHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** F-21, F-22: asking the language model through the Anthropic Messages API, with its limits and failures. */
final class ClaudeLanguageModelTest extends TestCase
{
    private const KEY = 'test-key-123';
    private const INPUT = 'Schüsse in Berlin-Neukölln';

    private ScriptedHttpClient $http;
    private InMemoryLanguageModelState $state;
    private CollectingLogger $log;
    private FakeClock $clock;

    protected function setUp(): void
    {
        $this->http = new ScriptedHttpClient();
        $this->state = new InMemoryLanguageModelState();
        $this->log = new CollectingLogger();
        $this->clock = new FakeClock(UtcInstant::fromIso('2026-12-13T12:00:00Z'));
    }

    #[Group('F-21')]
    public function testF21AC01TC01WithoutAModelNothingIsSent(): void
    {
        $client = $this->client(null);

        self::assertFalse($client->configured());
        self::assertFalse($client->ask(self::question())->available());
        self::assertSame([], $this->http->requests);
    }

    #[Group('F-21')]
    public function testF21AC02TC01OneRequestToTheMessagesApi(): void
    {
        $this->http->then(self::message('{"topic":"conflict"}'));

        $this->client(self::api('claude-haiku-5-5'))->ask(self::question());

        self::assertCount(1, $this->http->requests);
        $request = $this->http->requests[0];
        self::assertSame('https://api.anthropic.com/v1/messages', $request->url);
        self::assertNotNull($request->body);
        $body = json_decode($request->body->content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame('claude-haiku-5-5', $body['model']);
        self::assertStringContainsString('Ordne die Meldungen ein', (string) json_encode($body, JSON_UNESCAPED_UNICODE));
        self::assertStringContainsString(self::INPUT, (string) json_encode($body, JSON_UNESCAPED_UNICODE));
        self::assertSame(self::schema(), $body['output_config']['format']['schema']);
        self::assertSame(self::KEY, $request->headers['x-api-key']);
    }

    #[Group('F-21')]
    public function testF21AC02TC02TheKeyIsOnlyInTheHeader(): void
    {
        $this->http->then(self::message('{"topic":"conflict"}'));

        $this->client(self::api('claude-haiku-5-5'))->ask(self::question());

        $request = $this->http->requests[0];
        self::assertStringNotContainsString(self::KEY, $request->url);
        self::assertStringNotContainsString(self::KEY, $request->body->content ?? '');
        self::assertContains('x-api-key', $request->secrets);
    }

    #[Group('F-21')]
    public function testF21AC02TC03TheModelComesFromTheUri(): void
    {
        $this->http->then(self::message('{"topic":"conflict"}'));

        $this->client(self::api('claude-sonnet-5-5'))->ask(self::question());

        $body = json_decode($this->http->requests[0]->body->content ?? '', true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame('claude-sonnet-5-5', $body['model']);
    }

    #[Group('F-21')]
    public function testF21AC03TC01AnAnswerOfTheSchemaIsData(): void
    {
        $this->http->then(self::message('{"topic":"conflict"}'));

        $answer = $this->client(self::api('claude-haiku-5-5'))->ask(self::question());

        self::assertTrue($answer->available());
        self::assertSame(['topic' => 'conflict'], $answer->data);
    }

    /** @return iterable<string, array{string|array{FailureKind, string}, string}> answer of the API, cause named in the log */
    public static function failures(): iterable
    {
        yield 'F-21.AC04.TC01 server error' => [[FailureKind::ServerError, 'HTTP 500'], 'HTTP 500'];
        yield 'F-21.AC04.TC02 key refused' => [[FailureKind::ClientError, 'HTTP 401'], 'HTTP 401'];
        yield 'F-21.AC04.TC03 rate limit' => [[FailureKind::RateLimited, 'HTTP 429'], 'HTTP 429'];
        yield 'F-21.AC04.TC04 refusal' => [self::message('', 'refusal'), 'refusal'];
        yield 'F-21.AC04.TC05 cut off' => [self::message('{"topic":"con', 'max_tokens'), 'cut off'];
        yield 'F-21.AC04.TC06 no JSON' => [self::message('Ich kann das nicht einordnen'), 'JSON'];
        yield 'F-21.AC04.TC07 not of the schema' => [self::message('{"category":"conflict"}'), 'schema'];
        yield 'F-21.AC04.TC08 no answer' => [[FailureKind::Network, 'Connection refused'], 'Connection refused'];
        yield 'F-22.AC01.TC01 too slow' => [[FailureKind::Timeout, 'Timeout was reached'], 'Timeout'];
    }

    /** @param string|array{FailureKind, string} $response */
    #[Group('F-21')]
    #[Group('F-22')]
    #[DataProvider('failures')]
    public function testF21AC04EveryFailureMakesTheModelUnavailable(string|array $response, string $cause): void
    {
        $this->http->then($response);

        $answer = $this->client(self::api('claude-haiku-5-5'))->ask(self::question());

        self::assertFalse($answer->available());
        $logged = (string) json_encode($this->log->entries, JSON_UNESCAPED_UNICODE);
        self::assertStringContainsString($cause, $logged);
        // F-21.AC04.TC09: the log carries neither the key nor the texts that were asked about.
        self::assertStringNotContainsString(self::KEY, $logged);
        self::assertStringNotContainsString(self::INPUT, $logged);
    }

    #[Group('F-22')]
    public function testF22AC02TC01AtTheLimitNothingIsSent(): void
    {
        $this->state->write(new LanguageModelState('2026-12-13', 3));
        $this->clock->now = UtcInstant::fromIso('2026-12-13T23:59:59Z');

        $answer = $this->client(self::api('claude-haiku-5-5'), 3)->ask(self::question());

        self::assertFalse($answer->available());
        self::assertSame([], $this->http->requests);
    }

    #[Group('F-22')]
    public function testF22AC02TC02OneBelowTheLimitIsSent(): void
    {
        $this->state->write(new LanguageModelState('2026-12-13', 2));
        $this->http->then(self::message('{"topic":"conflict"}'));

        self::assertTrue($this->client(self::api('claude-haiku-5-5'), 3)->ask(self::question())->available());
        self::assertCount(1, $this->http->requests);
    }

    #[Group('F-22')]
    public function testF22AC02TC03ANewUtcDayStartsAgain(): void
    {
        $this->state->write(new LanguageModelState('2026-12-13', 3));
        $this->clock->now = UtcInstant::fromIso('2026-12-14T00:00:00Z');
        $this->http->then(self::message('{"topic":"conflict"}'));

        self::assertTrue($this->client(self::api('claude-haiku-5-5'), 3)->ask(self::question())->available());
        self::assertCount(1, $this->http->requests);
    }

    #[Group('F-22')]
    public function testF22AC02TC04FailedRequestsCount(): void
    {
        $this->http->then([FailureKind::ServerError, 'HTTP 500'])->then([FailureKind::ServerError, 'HTTP 500'])->then([FailureKind::ServerError, 'HTTP 500']);
        foreach (['10:00', '11:00', '12:00'] as $time) {
            $this->clock->now = UtcInstant::fromIso('2026-12-13T' . $time . ':00Z');
            $this->client(self::api('claude-haiku-5-5'), 3)->ask(self::question());
        }
        $this->clock->now = UtcInstant::fromIso('2026-12-13T13:00:00Z');

        self::assertFalse($this->client(self::api('claude-haiku-5-5'), 3)->ask(self::question())->available());
        self::assertCount(3, $this->http->requests);
    }

    #[Group('F-21')]
    public function testF21AC04AStateThatCannotBeWrittenMakesTheModelUnavailable(): void
    {
        $this->state->writeFails = 'Cannot write file state/language-model.json';
        $this->http->then(self::message('{"topic":"conflict"}'));

        $answer = $this->client(self::api('claude-haiku-5-5'))->ask(self::question());

        self::assertFalse($answer->available(), 'no exception reaches the plugin');
        self::assertStringContainsString('Cannot write file', (string) json_encode($this->log->entries));
    }

    #[Group('F-23')]
    public function testF23AFetcherOutOfTimeIsNoFailureOfTheModel(): void
    {
        $this->http->then([FailureKind::BudgetExhausted, 'run deadline reached']);

        $answer = $this->client(self::api('claude-haiku-5-5'))->ask(self::question());

        self::assertFalse($answer->available());
        self::assertSame(0, $this->state->state->consecutiveFailures, 'no outage mail because the fetcher ran out of time');
        self::assertSame(1, $this->state->state->requests, 'it may have been sent, so it counts against the limit');
    }

    /** A client per run of the fetcher, sharing what is kept about the model. */
    private function client(?ModelApi $api, int $maxRequestsPerDay = 1000): LanguageModelClient
    {
        return new LanguageModelClient($api, 'claude://claude-haiku-5-5', $this->http, $this->state, $this->clock, $this->log, $maxRequestsPerDay);
    }

    private static function api(string $model): ModelApi
    {
        return (new ClaudeApiFactory())->create(new ModelApiEnvironment(Decoded::of(['apiKey' => self::KEY]), $model));
    }

    private static function question(): ModelQuestion
    {
        return new ModelQuestion('Ordne die Meldungen ein', self::INPUT, self::schema());
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return ['type' => 'object', 'properties' => ['topic' => ['type' => 'string']], 'required' => ['topic'], 'additionalProperties' => false];
    }

    /** A response of the Messages API with the given text. */
    private static function message(string $text, string $stopReason = 'end_turn'): string
    {
        return (string) json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => $text === '' ? [] : [['type' => 'text', 'text' => $text]],
            'stop_reason' => $stopReason,
            'usage' => ['input_tokens' => 120, 'output_tokens' => 8],
        ]);
    }
}
