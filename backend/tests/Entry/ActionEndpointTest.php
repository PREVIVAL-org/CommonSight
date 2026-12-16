<?php

declare(strict_types=1);

namespace CommonSight\Tests\Entry;

use CommonSight\Application\ActionCatalog;
use CommonSight\Application\ActionDesk;
use CommonSight\Application\SnapshotItems;
use CommonSight\Application\StartPageGate;
use CommonSight\Entry\ActionEndpoint;
use CommonSight\Entry\EndpointAnswer;
use CommonSight\Model\Msg;
use CommonSight\Model\State\LayerState;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Auth\AuthProvider;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\ActionPreview;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\InMemorySnapshots;
use CommonSight\Tests\Support\InMemoryStates;
use CommonSight\Tests\Support\ScriptedIntegration;
use CommonSight\Tests\Support\TestAuthProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * X-03 to X-08 at the server: `api/action.php` with the test integration `test-actions` and its scripted other system
 * (doc/testcases/X-0*.testcases.md). W1 is in the current AT snapshot of the warnings; V1 is admitted by its cookie `member`.
 */
final class ActionEndpointTest extends TestCase
{
    private const W1 = 'geosphere-warnings:aw-1001';
    private const V1 = ['member' => '42'];

    private ScriptedIntegration $other;
    private CollectingLogger $log;
    private InMemoryStates $states;
    private InMemorySnapshots $snapshots;

    protected function setUp(): void
    {
        $this->other = new ScriptedIntegration();
        $this->log = new CollectingLogger();
        $this->states = new InMemoryStates();
        $this->snapshots = new InMemorySnapshots();
        $this->publish([['kind' => 'warning', 'id' => self::W1, 'title' => 'Gewitterwarnung']]);
    }

    // X-03: state

    #[Group('X-03')]
    public function testX03AC02TC05AFailureWhileAskingIsUnavailableAndLogged(): void
    {
        $this->other->stateFails = true;

        $answer = $this->state(self::V1);

        self::assertSame(200, $answer->status);
        self::assertSame(['state' => 'unavailable'], $answer->body);
        $line = $this->logLine();
        self::assertSame('note', $line['action']);
        self::assertSame('warnings', $line['layer']);
        self::assertSame(self::W1, $line['item']);
        self::assertSame('HTTP 503', $line['cause']);
    }

    #[Group('X-03')]
    public function testAvailableIsAnswered(): void
    {
        self::assertSame(['state' => 'available'], $this->state(self::V1)->body);
    }

    #[Group('X-03')]
    public function testX03AC03TC02ADoneStateCarriesItsLinkAndLinkText(): void
    {
        $this->other->state = ActionState::done('https://forum.example/thread/1', new Msg('integration.test-actions.note.open'));

        self::assertSame(
            ['state' => 'done', 'resultLink' => 'https://forum.example/thread/1', 'linkText' => ['key' => 'integration.test-actions.note.open']],
            self::json($this->state(self::V1)->body),
        );
    }

    #[Group('X-03')]
    public function testX03AC05TC02AResultLinkThatIsNotHttpIsUnavailable(): void
    {
        $this->other->state = ActionState::done('javascript:alert(1)');

        self::assertSame(['state' => 'unavailable'], $this->state(self::V1)->body);
        self::assertSame('action.stateFailed', $this->log->entries[array_key_last($this->log->entries)][1]);
    }

    // X-04: preview and result

    #[Group('X-04')]
    public function testThePreviewOfThePlugin(): void
    {
        $answer = $this->endpoint()->answer($this->server('GET'), self::V1, $this->query('preview'), '');

        self::assertSame(200, $answer->status);
        self::assertSame(['title' => 'Testtitel', 'lines' => ['Zeile 1', 'Zeile 2']], $answer->body);
    }

    #[Group('X-04')]
    public function testX04AC07TC02TheResultReachesTheBrowser(): void
    {
        $answer = $this->carry(self::V1);

        self::assertSame(200, $answer->status);
        self::assertSame([
            'state' => 'done',
            'confirmationMessage' => ['key' => 'integration.test-actions.note.done'],
            'resultLink' => 'https://forum.example/thread/7',
            'linkText' => ['key' => 'integration.test-actions.note.open'],
        ], self::json($answer->body));
    }

    #[Group('X-04')]
    public function testX04AC11TC03APreviewWithNothingToCarryOutSaysSo(): void
    {
        $this->other->preview = new ActionPreview('Kein Plugin verfügbar', ['Für diese Meldung ist noch kein Plugin eingerichtet, das eine Aktion ausführt.'], runnable: false);

        $answer = $this->endpoint()->answer($this->server('GET'), self::V1, $this->query('preview'), '');

        self::assertSame(200, $answer->status);
        self::assertSame(['title' => 'Kein Plugin verfügbar', 'lines' => ['Für diese Meldung ist noch kein Plugin eingerichtet, das eine Aktion ausführt.'], 'runnable' => false], $answer->body);
    }

    #[Group('X-04')]
    public function testX04AC11TC02NothingToCarryOutIsRefusedWithoutCarryingOut(): void
    {
        $this->other->preview = new ActionPreview('Kein Plugin verfügbar', [], runnable: false);

        $answer = $this->carry(self::V1);

        self::assertSame(403, $answer->status);
        self::assertSame(['error' => 'refused'], $answer->body);
        self::assertSame([], $this->other->runs());
    }

    #[Group('X-04')]
    public function testX04AC07TC04AResultLinkThatIsNotHttpFails(): void
    {
        $this->other->result = ActionState::done('ftp://forum.example/7');

        $answer = $this->carry(self::V1);

        self::assertSame(502, $answer->status);
        self::assertSame(['error' => 'failed'], $answer->body);
    }

    #[Group('X-04')]
    public function testX04AC08TC02AResultWithoutItsOptionalParts(): void
    {
        $this->other->result = ActionState::done();

        $answer = $this->carry(self::V1);

        self::assertSame(200, $answer->status);
        self::assertSame(['state' => 'done'], $answer->body);
    }

    // X-05: the endpoint

    #[Group('X-05')]
    public function testX05AC01TC01NotAdmittedCarriesOutNothing(): void
    {
        self::assertSame(403, $this->carry([])->status);
        self::assertSame([], $this->other->calls);
    }

    #[Group('X-05')]
    public function testX05AC01TC02NotAdmittedGetsNoState(): void
    {
        self::assertSame(403, $this->state([])->status);
    }

    #[Group('X-05')]
    public function testX05AC02TC01AForeignSiteIsRefused(): void
    {
        $answer = $this->endpoint()->answer($this->server('POST', 'cross-site'), self::V1, [], $this->body());

        self::assertSame(403, $answer->status);
        self::assertSame([], $this->other->runs());
    }

    #[Group('X-05')]
    public function testAPostThatIsNotJsonIsRefused(): void
    {
        $server = ['CONTENT_TYPE' => 'text/plain'] + $this->server('POST', null);

        $answer = $this->endpoint()->answer($server, self::V1, [], $this->body());

        self::assertSame(415, $answer->status, 'a form of a foreign site can send text/plain without asking first');
        self::assertSame([], $this->other->runs());
    }

    #[Group('X-05')]
    public function testX05AC02TC02TheOwnSiteIsAccepted(): void
    {
        self::assertSame(200, $this->endpoint()->answer($this->server('POST', 'same-origin'), self::V1, [], $this->body())->status);
    }

    #[Group('X-05')]
    public function testX05AC03TC01CarryingOutNeedsPost(): void
    {
        $answer = $this->endpoint()->answer($this->server('GET'), self::V1, $this->query('run'), '');

        self::assertSame(405, $answer->status);
        self::assertSame(['Allow' => 'POST'], $answer->headers);
    }

    #[Group('X-05')]
    public function testX05AC04TC01ExactlySixteenKilobytesPass(): void
    {
        $body = $this->body();
        $body .= str_repeat(' ', ActionEndpoint::MAX_BYTES - strlen($body));

        self::assertNotSame(413, $this->endpoint()->answer($this->server('POST'), self::V1, [], $body)->status);
    }

    #[Group('X-05')]
    public function testX05AC04TC02OneByteMoreIsTooLarge(): void
    {
        $body = $this->body();
        $body .= str_repeat(' ', ActionEndpoint::MAX_BYTES + 1 - strlen($body));

        self::assertSame(413, $this->endpoint()->answer($this->server('POST'), self::V1, [], $body)->status);
    }

    #[Group('X-05')]
    public function testX05AC05TC01AnItemNoLongerThereIsGone(): void
    {
        $this->publish([]);

        $answer = $this->carry(self::V1);

        self::assertSame(404, $answer->status);
        self::assertSame(['error' => 'gone'], $answer->body);
        self::assertSame([], $this->other->runs());
    }

    #[Group('X-05')]
    public function testX05AC05TC02UnknownActionLayerOrScope(): void
    {
        self::assertSame(404, $this->carry(self::V1, ['action' => 'nope'])->status, 'unknown action');
        self::assertSame(400, $this->carry(self::V1, ['layer' => 'Foo!'])->status, 'invalid layer');
        self::assertSame(400, $this->carry(self::V1, ['scope' => 'XX'])->status, 'invalid scope');
        self::assertSame([], $this->other->runs());
    }

    #[Group('X-05')]
    public function testX05AC06TC01ContentFromTheBrowserIsIgnored(): void
    {
        $this->carry(self::V1, ['title' => 'Fake', 'text' => 'Fake', 'comment' => 'Fake']);

        $subject = $this->other->runs()[0]['subject'];
        self::assertSame(self::W1, $subject->item->get('id')->string());
        self::assertSame('Gewitterwarnung', $subject->item->get('title')->string());
        self::assertSame(Scope::AT, $subject->scope);
        self::assertSame('warnings', $subject->layer->value);
    }

    #[Group('X-05')]
    public function testWithoutAnIntegrationTheEndpointDoesNotExist(): void
    {
        self::assertSame(404, (new ActionEndpoint(null))->answer($this->server('POST'), self::V1, [], $this->body())->status);
    }

    // X-06: no identity in the core

    #[Group('X-06')]
    public function testX06AC02TC01WithoutAuthProviderTheStateIsAsked(): void
    {
        $answer = $this->endpoint(null)->answer($this->server('GET'), [], $this->query('state'), '');

        self::assertSame(['state' => 'available'], $answer->body);
        self::assertCount(1, $this->other->calls);
    }

    #[Group('X-06')]
    public function testX06AC02TC02WithoutAuthProviderAnActionIsCarriedOut(): void
    {
        $answer = $this->endpoint(null)->answer($this->server('POST'), [], [], $this->body());

        self::assertSame(200, $answer->status);
        self::assertSame('https://forum.example/thread/7', $answer->body['resultLink'] ?? null);
    }

    #[Group('X-06')]
    public function testX06AC03TC01To03TheCookiesReachThePlugin(): void
    {
        $cookies = ['member' => '42', 'forum_session' => 'abc123'];

        $this->state($cookies);
        $this->endpoint()->answer($this->server('GET'), $cookies, $this->query('preview'), '');
        $this->carry($cookies);

        self::assertSame(['state', 'preview', 'preview', 'run'], array_column($this->other->calls, 'op'), 'carrying out asks the preview first, X-04.AC11');
        foreach ($this->other->calls as $call) {
            self::assertSame($cookies, $call['subject']->cookies, $call['op']);
        }
    }

    // X-08: failures and log

    #[Group('X-08')]
    public function testX08AC01TC01AFailureOfTheOtherSystem(): void
    {
        $this->other->result = null;
        $this->other->failure = 'HTTP 502';

        $answer = $this->carry(self::V1);

        self::assertSame(502, $answer->status);
        self::assertSame(['error' => 'failed'], $answer->body);
    }

    #[Group('X-08')]
    public function testX08AC01TC02TheLogKeepsNothingAboutTheVisitor(): void
    {
        $this->other->result = null;
        $this->other->failure = 'HTTP 502';

        $this->carry(self::V1);

        $line = $this->logLine();
        self::assertSame(['integration' => 'test-actions', 'action' => 'note', 'layer' => 'warnings', 'item' => self::W1, 'outcome' => 'failed', 'cause' => 'HTTP 502'], $line);
        $text = json_encode($this->log->entries, JSON_UNESCAPED_UNICODE) ?: '';
        self::assertStringNotContainsString('member', $text);
        self::assertStringNotContainsString('"42"', $text);
    }

    #[Group('X-08')]
    public function testX08AC01TC03TheLogOfASuccess(): void
    {
        $this->carry(self::V1);

        self::assertSame('done', $this->logLine()['outcome']);
        $text = json_encode($this->log->entries, JSON_UNESCAPED_UNICODE) ?: '';
        self::assertStringNotContainsString('member', $text);
    }

    #[Group('X-08')]
    public function testARefusalOfThePluginIsPassedOnWithItsMessage(): void
    {
        $this->other->result = ActionState::unavailable(new Msg('integration.test-actions.refused'));

        $answer = $this->carry(self::V1);

        self::assertSame(403, $answer->status);
        self::assertSame(['error' => 'refused', 'message' => ['key' => 'integration.test-actions.refused']], json_decode(json_encode($answer->body, JSON_THROW_ON_ERROR), true));
    }

    // helpers

    /** @param list<array<string, mixed>> $items the items of the current AT snapshot of the warnings */
    private function publish(array $items): void
    {
        $file = $this->snapshots->write(LayerId::from('warnings'), Scope::AT, 'v' . count($this->snapshots->files), json_encode(['items' => $items], JSON_THROW_ON_ERROR));
        $state = LayerState::pending(LayerId::from('warnings'), Scope::AT);
        $this->states->write(new LayerState($state->layer, $state->scope, 'v1', $file, null, null, null, null, count($items), [], null, 0, null));
    }

    private function endpoint(?AuthProvider $provider = new TestAuthProvider()): ActionEndpoint
    {
        $description = new ActionDescription(
            'note',
            'warnings',
            'warning',
            new Msg('integration.test-actions.note.label'),
            new Msg('integration.test-actions.note.confirm'),
        );

        return new ActionEndpoint(new ActionDesk(
            new StartPageGate($provider, $this->log),
            ActionCatalog::of(['test-actions' => [[$description], $this->other]]),
            new SnapshotItems($this->states, $this->snapshots),
            $this->log,
        ));
    }

    /** @return array<string, string> */
    private function server(string $method, ?string $site = 'same-origin'): array
    {
        $server = ['REQUEST_METHOD' => $method, 'HTTPS' => 'on', 'HTTP_HOST' => 'lagezentrum.example', 'REQUEST_URI' => '/api/action.php'];
        if ($method === 'POST') {
            $server['CONTENT_TYPE'] = 'application/json';
        }
        if ($site !== null) {
            $server['HTTP_SEC_FETCH_SITE'] = $site;
        }

        return $server;
    }

    /** @return array<string, string> */
    private function query(string $op): array
    {
        return ['op' => $op, 'action' => 'note', 'layer' => 'warnings', 'scope' => 'AT', 'item' => self::W1];
    }

    /** @param array<string, string> $change */
    private function body(array $change = []): string
    {
        return json_encode([...['action' => 'note', 'layer' => 'warnings', 'scope' => 'AT', 'item' => self::W1], ...$change], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /** @param array<string, string> $cookies */
    private function state(array $cookies): EndpointAnswer
    {
        return $this->endpoint()->answer($this->server('GET'), $cookies, $this->query('state'), '');
    }

    /**
     * @param array<string, string> $cookies
     * @param array<string, string> $change
     */
    private function carry(array $cookies, array $change = []): EndpointAnswer
    {
        return $this->endpoint()->answer($this->server('POST'), $cookies, [], $this->body($change));
    }

    /**
     * The body as the browser reads it (texts as their JSON).
     *
     * @param array<string, mixed>|null $body
     * @return mixed
     */
    private static function json(?array $body): mixed
    {
        return json_decode(json_encode($body, JSON_THROW_ON_ERROR), true);
    }

    /** @return array<string, mixed> the context of the last log line of an action */
    private function logLine(): array
    {
        $lines = array_values(array_filter($this->log->entries, static fn(array $e): bool => str_starts_with($e[1], 'action.')));
        self::assertNotSame([], $lines, 'no log line of an action');

        return $lines[count($lines) - 1][2];
    }
}
