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
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\InMemorySnapshots;
use CommonSight\Tests\Support\InMemoryStates;
use CommonSight\Tests\Support\ScriptedIntegration;
use CommonSight\Tests\Support\TestAuthProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * X-10 at the server: the states of several items in one `POST api/action.php` with op `states`, with the test
 * integration `test-actions` (doc/testcases/X-09.testcases.md). W1 to W3 are in the current AT snapshot of the
 * warnings; V1 is admitted by its cookie `member`.
 */
final class ActionStatesTest extends TestCase
{
    private const W1 = 'geosphere-warnings:aw-1001';
    private const W2 = 'geosphere-warnings:aw-1002';
    private const W3 = 'geosphere-warnings:aw-1003';
    private const GONE = 'geosphere-warnings:gone';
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
        $this->publish([self::warning(self::W1), self::warning(self::W2), self::warning(self::W3)]);
    }

    #[Group('X-10.AC01.TC02')]
    public function testX10AC01TC02OneCallAnswersTheStatesOfAllItems(): void
    {
        $this->other->stateOf = [
            self::W1 => ActionState::available(),
            self::W2 => ActionState::done('https://forum.example/thread/2'),
            self::W3 => ActionState::unavailable(),
        ];

        $answer = $this->ask([self::W1, self::W2, self::W3]);

        self::assertSame(200, $answer->status);
        self::assertSame(['states' => [
            self::W1 => ['state' => 'available'],
            self::W2 => ['state' => 'done', 'resultLink' => 'https://forum.example/thread/2'],
            self::W3 => ['state' => 'unavailable'],
        ]], self::json($answer->body));
        self::assertCount(1, $this->other->calls);
        self::assertSame('states', $this->other->calls[0]['op']);
        self::assertSame([self::W1, self::W2, self::W3], $this->askedItems());
    }

    #[Group('X-10.AC04.TC01')]
    public function testX10AC04TC01AnItemThatIsNotInTheSnapshotIsLeftOut(): void
    {
        $answer = $this->ask([self::W1, self::GONE]);

        self::assertSame(200, $answer->status);
        self::assertSame(['states' => [self::W1 => ['state' => 'available']]], self::json($answer->body));
        self::assertSame([self::W1], $this->askedItems());
    }

    #[Group('X-10.AC04.TC02')]
    public function testX10AC04TC02AnItemOfAnotherKindIsLeftOut(): void
    {
        $this->publish([self::warning(self::W1), ['kind' => 'index', 'id' => 'x:index-1', 'title' => 'Index']]);

        $answer = $this->ask([self::W1, 'x:index-1']);

        self::assertSame(['states' => [self::W1 => ['state' => 'available']]], self::json($answer->body));
    }

    #[Group('X-10.AC04.TC03')]
    public function testX10AC04TC03WithoutAnItemOfTheSnapshotTheIntegrationIsNotAsked(): void
    {
        $answer = $this->ask([self::GONE]);

        self::assertSame(200, $answer->status);
        self::assertSame('{"states":{}}', json_encode($answer->body, JSON_THROW_ON_ERROR));
        self::assertSame([], $this->other->calls);
    }

    #[Group('X-10.AC05.TC01')]
    public function testX10AC05TC01FiftyOneItemsAreRefused(): void
    {
        $answer = $this->ask(self::ids(51));

        self::assertSame(400, $answer->status);
        self::assertSame([], $this->other->calls);
    }

    #[Group('X-10.AC05.TC02')]
    public function testX10AC05TC02FiftyItemsAreAnswered(): void
    {
        $ids = self::ids(50);
        $this->publish(array_map(self::warning(...), $ids));

        $answer = $this->ask($ids);

        self::assertSame(200, $answer->status);
        self::assertSame($ids, array_keys(self::json($answer->body)['states']));
    }

    #[Group('X-10.AC05.TC03')]
    public function testX10AC05TC03MalformedRequests(): void
    {
        self::assertSame(400, $this->post(['op' => 'states', 'action' => 'note', 'layer' => 'warnings', 'scope' => 'AT', 'items' => 'W1'])->status);
        self::assertSame(400, $this->post(['op' => 'states', 'action' => 'note', 'layer' => 'warnings', 'scope' => 'AT', 'items' => []])->status);
        self::assertSame(404, $this->post(['op' => 'states', 'action' => 'nope', 'layer' => 'warnings', 'scope' => 'AT', 'items' => [self::W1]])->status);
        self::assertSame([], $this->other->calls);
    }

    #[Group('X-10.AC06.TC01')]
    public function testX10AC06TC01AVisitorWhoIsNotAdmittedGetsNothing(): void
    {
        $answer = $this->ask([self::W1], cookies: []);

        self::assertSame(403, $answer->status);
        self::assertSame([], $this->other->calls);
    }

    #[Group('X-10.AC06.TC02')]
    public function testX10AC06TC02AForeignSiteIsRefused(): void
    {
        $answer = $this->ask([self::W1], site: 'cross-site');

        self::assertSame(403, $answer->status);
        self::assertSame([], $this->other->calls);
    }

    #[Group('X-10.AC07.TC01')]
    public function testX10AC07TC01AFailingIntegrationMakesEveryItemUnavailableAndIsLoggedOnce(): void
    {
        $this->other->stateFails = true;
        $this->other->stateFailure = 'other system: timeout';

        $answer = $this->ask([self::W1, self::W2]);

        self::assertSame(200, $answer->status);
        self::assertSame(['states' => [self::W1 => ['state' => 'unavailable'], self::W2 => ['state' => 'unavailable']]], self::json($answer->body));
        $lines = array_values(array_filter($this->log->entries, static fn(array $e): bool => str_starts_with($e[1], 'action.')));
        self::assertCount(1, $lines);
        self::assertSame('action.stateFailed', $lines[0][1]);
        self::assertSame(
            ['integration' => 'test-actions', 'action' => 'note', 'layer' => 'warnings', 'outcome' => 'unknown', 'cause' => 'other system: timeout'],
            $lines[0][2],
        );
        $text = json_encode($lines[0], JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('42', $text);
        self::assertStringNotContainsString('aw-1001', $text);
    }

    // helpers

    /** @return array<string, mixed> */
    private static function warning(string $id): array
    {
        return ['kind' => 'warning', 'id' => $id, 'title' => 'Gewitterwarnung'];
    }

    /** @return list<string> */
    private static function ids(int $count): array
    {
        return array_map(static fn(int $n): string => sprintf('geosphere-warnings:aw-%04d', 2000 + $n), range(1, $count));
    }

    /** @param list<array<string, mixed>> $items the items of the current AT snapshot of the warnings */
    private function publish(array $items): void
    {
        $file = $this->snapshots->write(LayerId::from('warnings'), Scope::AT, 'v' . count($this->snapshots->files), json_encode(['items' => $items], JSON_THROW_ON_ERROR));
        $state = LayerState::pending(LayerId::from('warnings'), Scope::AT);
        $this->states->write(new LayerState($state->layer, $state->scope, 'v1', $file, null, null, null, null, count($items), [], null, 0, null));
    }

    private function endpoint(?AuthProvider $provider = new TestAuthProvider()): ActionEndpoint
    {
        $description = new ActionDescription('note', 'warnings', 'warning', new Msg('integration.test-actions.note.label'), new Msg('integration.test-actions.note.confirm'));

        return new ActionEndpoint(new ActionDesk(
            new StartPageGate($provider, $this->log),
            ActionCatalog::of(['test-actions' => [[$description], $this->other]]),
            new SnapshotItems($this->states, $this->snapshots),
            $this->log,
        ));
    }

    /**
     * @param list<string> $items
     * @param array<string, string> $cookies
     */
    private function ask(array $items, array $cookies = self::V1, string $site = 'same-origin'): EndpointAnswer
    {
        return $this->post(['op' => 'states', 'action' => 'note', 'layer' => 'warnings', 'scope' => 'AT', 'items' => $items], $cookies, $site);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $cookies
     */
    private function post(array $body, array $cookies = self::V1, string $site = 'same-origin'): EndpointAnswer
    {
        $server = ['REQUEST_METHOD' => 'POST', 'HTTPS' => 'on', 'HTTP_HOST' => 'lagezentrum.example', 'REQUEST_URI' => '/api/action.php', 'CONTENT_TYPE' => 'application/json', 'HTTP_SEC_FETCH_SITE' => $site];

        return $this->endpoint()->answer($server, $cookies, [], json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** @return list<string> the item ids the integration was asked about, in its last call */
    private function askedItems(): array
    {
        $call = $this->other->calls[count($this->other->calls) - 1];

        return array_map(static fn(ActionSubject $subject): string => $subject->item->get('id')->string() ?? '', $call['subjects'] ?? []);
    }

    /**
     * The body as the browser reads it.
     *
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    private static function json(?array $body): array
    {
        return json_decode(json_encode($body, JSON_THROW_ON_ERROR), true);
    }
}
