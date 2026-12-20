<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\Msg;
use CommonSight\Sdk\Integration\ActionFailure;
use CommonSight\Sdk\Integration\ActionPreview;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Sdk\Integration\Integration;

/**
 * The other system of the test integration `test-actions` (doc/testcases/X-0*): answers what the test scripts and
 * records what it was asked.
 */
final class ScriptedIntegration implements Integration
{
    public ActionState $state;
    public ActionPreview $preview;
    /** the result of carrying out; null: carrying out fails with $failure */
    public ?ActionState $result;
    public ?string $failure = null;
    public bool $stateFails = false;

    /** the cause a failing state names */
    public string $stateFailure = 'HTTP 503';

    /** @var array<string, ActionState> states by item id, for states(); an item without one gets $state */
    public array $stateOf = [];

    /** @var list<array{action: string, subject: ActionSubject, op: string, subjects?: list<ActionSubject>}> */
    public array $calls = [];

    public function __construct()
    {
        $this->state = ActionState::available();
        $this->preview = new ActionPreview('Testtitel', ['Zeile 1', 'Zeile 2']);
        $this->result = ActionState::done('https://forum.example/thread/7', new Msg('integration.test-actions.note.open'), new Msg('integration.test-actions.note.done'));
    }

    public function state(string $action, ActionSubject $subject): ActionState
    {
        $this->calls[] = ['action' => $action, 'subject' => $subject, 'op' => 'state'];
        if ($this->stateFails) {
            throw new ActionFailure($this->stateFailure);
        }

        return $this->state;
    }

    public function states(string $action, array $subjects): array
    {
        $this->calls[] = ['action' => $action, 'subject' => $subjects[0], 'op' => 'states', 'subjects' => $subjects];
        if ($this->stateFails) {
            throw new ActionFailure($this->stateFailure);
        }

        return array_map(fn(ActionSubject $subject): ActionState => $this->stateOf[$subject->item->get('id')->string() ?? ''] ?? $this->state, $subjects);
    }

    public function preview(string $action, ActionSubject $subject): ActionPreview
    {
        $this->calls[] = ['action' => $action, 'subject' => $subject, 'op' => 'preview'];

        return $this->preview;
    }

    public function run(string $action, ActionSubject $subject): ActionState
    {
        $this->calls[] = ['action' => $action, 'subject' => $subject, 'op' => 'run'];
        if ($this->result === null) {
            throw new ActionFailure($this->failure ?? 'HTTP 502');
        }

        return $this->result;
    }

    /** @return list<array{action: string, subject: ActionSubject, op: string, subjects?: list<ActionSubject>}> */
    public function runs(): array
    {
        return array_values(array_filter($this->calls, static fn(array $c): bool => $c['op'] === 'run'));
    }
}
