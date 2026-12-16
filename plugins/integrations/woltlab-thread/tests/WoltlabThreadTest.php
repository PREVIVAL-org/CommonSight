<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration\Tests;

use CommonSight\Model\Decoded;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Plugin\WoltlabThreadIntegration\ForumClient;
use CommonSight\Plugin\WoltlabThreadIntegration\ForumSettings;
use CommonSight\Plugin\WoltlabThreadIntegration\WoltlabThread;
use CommonSight\Plugin\WoltlabThreadIntegration\WoltlabThreadFactory;
use CommonSight\Sdk\Integration\ActionFailure;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** The CommonSight side of `woltlab-thread` (doc/testcases/X-WT.testcases.md); the forum package is a fake here. */
final class WoltlabThreadTest extends TestCase
{
    private const FORUM = 'https://previval.org/forum/';
    private const ENDPOINT = self::FORUM . 'index.php?commonsight-thread/';
    private const SECRET = 'geheim-geheim-geheim-geheim-geheim-1';
    private const SESSION = 'c2lnbmF0dXJl-AQIDBAUGBwgJCgsMDQ4PEBESExQV';
    private const NOW = 1790000000;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
    }

    #[Group('X-WT-01')]
    public function testXWT01AC01TC01OffersTheActionWithItsLabelAndConfirmLabel(): void
    {
        $action = (new WoltlabThreadFactory())->describe()->actions[0];

        self::assertSame(['thread', 'warnings', 'warning'], [$action->id, $action->layer, $action->kind]);
        self::assertSame('integration.woltlab-thread.label', $action->label->key);
        self::assertSame('integration.woltlab-thread.confirm', $action->confirmLabel?->key);
        $texts = json_decode((string) file_get_contents(__DIR__ . '/../messages/de.json'), true);
        self::assertSame('Thema im Forum erstellen', $texts['integration.woltlab-thread.label']);
        self::assertSame('Im Forum posten', $texts['integration.woltlab-thread.confirm']);
    }

    #[Group('X-WT-01')]
    public function testXWT01AC01TC02AsksTheForumWithTheSessionAndIsAvailable(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"available"}');

        $state = $this->thread()->state('thread', $this->subject());

        self::assertSame(ActionState::AVAILABLE, $state->state);
        self::assertCount(1, $this->http->requests);
        $request = $this->http->requests[0];
        self::assertSame(self::ENDPOINT, $request->url);
        self::assertSame(
            ['board' => 69, 'op' => 'state', 'session' => self::SESSION, 'key' => 'AT|warnings|geosphere:w1'],
            json_decode((string) $request->body?->content, true),
        );
    }

    #[Group('X-WT-01')]
    public function testXWT01AC01TC03WithoutTheSessionCookieTheActionIsUnavailableAndTheForumIsNotAsked(): void
    {
        $state = $this->thread()->state('thread', $this->subject(cookies: ['other' => 'x']));

        self::assertSame(ActionState::UNAVAILABLE, $state->state);
        self::assertSame([], $this->http->requests);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidSettings(): iterable
    {
        $valid = ['forumUrl' => self::FORUM, 'board' => 69, 'secret' => self::SECRET, 'cookie' => 'wsc_user_session'];
        yield 'http address' => [['forumUrl' => 'http://previval.org/forum/'] + $valid, 'forumUrl'];
        yield 'address without /' => [['forumUrl' => 'https://previval.org/forum'] + $valid, 'forumUrl'];
        yield 'board 0' => [['board' => 0] + $valid, 'board'];
        yield 'secret of 31 characters' => [['secret' => str_repeat('s', 31)] + $valid, 'secret'];
        yield 'no cookie name' => [['cookie' => ''] + $valid, 'cookie'];
    }

    /** @param array<string, mixed> $settings */
    #[Group('X-WT-01')]
    #[DataProvider('invalidSettings')]
    public function testXWT01AC01TC04RefusesInvalidSettingsNamingTheSetting(array $settings, string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/^' . $name . ':/');

        (new WoltlabThreadFactory())->create(new IntegrationEnvironment(Decoded::of($settings), $this->http));
    }

    #[Group('X-WT-02')]
    public function testXWT02AC01TC01SignsEveryCallOverTimeAndBody(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"available"}');

        $this->thread()->state('thread', $this->subject());

        $request = $this->http->requests[0];
        $body = (string) $request->body?->content;
        self::assertSame((string) self::NOW, $request->headers['X-CommonSight-Time']);
        self::assertSame(hash_hmac('sha256', self::NOW . "\n" . $body, self::SECRET), $request->headers['X-CommonSight-Signature']);
        self::assertContains('X-CommonSight-Signature', $request->secrets, 'the signature is never logged');
    }

    #[Group('X-WT-03')]
    public function testXWT03AC01TC01AUserWhoMayNotStartThreadsGetsNoButton(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"unavailable","reason":"permission"}');

        self::assertSame(ActionState::UNAVAILABLE, $this->thread()->state('thread', $this->subject())->state);
    }

    #[Group('X-WT-03')]
    public function testXWT03AC02TC01PermissionLostBeforeConfirmingIsRefusedWithItsMessage(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"refused","reason":"permission"}');

        $state = $this->thread()->run('thread', $this->subject());

        self::assertSame(ActionState::UNAVAILABLE, $state->state);
        self::assertSame('integration.woltlab-thread.refused.permission', $state->message?->key);
    }

    #[Group('X-WT-04')]
    public function testXWT04AC01TC01AnExistingThreadIsDoneWithItsLink(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4711/"}');

        $state = $this->thread()->state('thread', $this->subject());

        self::assertSame(ActionState::DONE, $state->state);
        self::assertSame('https://previval.org/forum/index.php?thread/4711/', $state->resultLink);
        self::assertSame('integration.woltlab-thread.open', $state->linkText?->key);
    }

    #[Group('X-WT-04')]
    public function testXWT04AC01TC02CarryingOutEndsDoneWithTheThreadAndTheConfirmation(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4711/"}');

        $state = $this->thread()->run('thread', $this->subject());

        self::assertSame(ActionState::DONE, $state->state);
        self::assertSame('https://previval.org/forum/index.php?thread/4711/', $state->resultLink);
        self::assertSame('integration.woltlab-thread.created', $state->confirmationMessage?->key);
    }

    #[Group('X-WT-07')]
    public function testXWT07AC01TC01PostsExactlyWhatThePreviewShows(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"done","link":"https://previval.org/forum/index.php?thread/4711/"}');
        $thread = $this->thread();

        $preview = $thread->preview('thread', $this->subject());
        $thread->run('thread', $this->subject());

        $call = json_decode((string) $this->http->requests[0]->body?->content, true);
        self::assertSame('create', $call['op']);
        self::assertSame($preview->title, $call['title']);
        self::assertSame($preview->lines, array_map(
            static fn(array $p): string => $p['text'] . ($p['link']['text'] ?? ''),
            $call['paragraphs'],
        ));
        self::assertCount(1, $this->http->requests, 'the preview asks the forum nothing');
    }

    #[Group('X-WT-09')]
    public function testXWT09AC01TC01BeyondTheLimitTheForumRefusesWithTheLimitMessage(): void
    {
        $this->http->respond(self::ENDPOINT, '{"state":"refused","reason":"limit"}');

        $state = $this->thread()->run('thread', $this->subject());

        self::assertSame(ActionState::UNAVAILABLE, $state->state);
        self::assertSame('integration.woltlab-thread.refused.limit', $state->message?->key);
    }

    /** @return iterable<string, array{string|FailureKind}> */
    public static function failures(): iterable
    {
        yield 'no answer within the time limit' => [FailureKind::Timeout];
        yield 'signature refused (401)' => [FailureKind::ClientError];
        yield 'not JSON' => ['<html>Wartungsarbeiten</html>'];
        yield 'unknown state' => ['{"state":"maybe"}'];
        yield 'done without https link' => ['{"state":"done","link":"http://previval.org/forum/"}'];
        yield 'created nothing' => ['{"state":"available"}'];
    }

    #[Group('X-WT-08')]
    #[DataProvider('failures')]
    public function testXWT08AC01TC01AFailingForumFailsTheAction(string|FailureKind $answer): void
    {
        $this->http->respond(self::ENDPOINT, $answer);

        $this->expectException(ActionFailure::class);

        $this->thread()->run('thread', $this->subject());
    }

    private function thread(): WoltlabThread
    {
        $settings = ForumSettings::from(Decoded::of(['forumUrl' => self::FORUM, 'board' => 69, 'secret' => self::SECRET, 'cookie' => 'wsc_user_session']));

        return new WoltlabThread(new ForumClient($this->http, $settings, static fn(): int => self::NOW), $settings);
    }

    /** @param array<string, string>|null $cookies */
    private function subject(?array $cookies = null): ActionSubject
    {
        return new ActionSubject(LayerId::from('warnings'), Scope::AT, Decoded::of([
            'kind' => 'warning',
            'id' => 'geosphere:w1',
            'title' => 'Gewitterwarnung · Orange',
            'url' => 'https://warnungen.zamg.at/',
            'regionIds' => ['AT-9', 'AT-3'],
            'hazard' => ['key' => 'hazard.thunderstorm'],
            'severity' => 'Severe',
            'awareness' => 'orange',
            'area' => 'Wien, Niederösterreich',
            'onset' => '2026-09-28T10:00:00Z',
            'expires' => '2026-09-29T06:00:00Z',
            'sections' => [['heading' => 'description', 'text' => 'Gewitter mit Hagel.']],
        ]), $cookies ?? ['wsc_user_session' => self::SESSION], 'https://lagezentrum.example/');
    }
}
