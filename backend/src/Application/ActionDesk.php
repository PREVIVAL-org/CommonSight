<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Domain\Action\ActionCall;
use CommonSight\Domain\Action\StatesCall;
use CommonSight\Model\Decoded;
use CommonSight\Port\Logger;
use CommonSight\Sdk\Auth\AuthRequest;
use CommonSight\Sdk\Integration\ActionFailure;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Sdk\Integration\Integration;

/**
 * Answers the state and preview of an action and carries it out (X-02 to X-10): only for a visitor the start page
 * admits, about an item of the current snapshot. Who the visitor is, and whether that matters, is the business of the
 * integration, which gets the cookies of the request (X-06). The log names action, item, outcome and cause, never
 * anything of the request.
 */
final class ActionDesk
{
    public function __construct(
        private readonly StartPageGate $gate,
        private readonly ActionCatalog $catalog,
        private readonly SnapshotItems $items,
        private readonly Logger $log,
    ) {}

    public function state(AuthRequest $request, ActionCall $call): ActionAnswer
    {
        return $this->with($request, $call, function (string $id, Integration $integration, ActionSubject $subject) use ($call): ActionAnswer {
            try {
                return ActionAnswer::of(200, self::stateBody($integration->state($call->action, $subject)));
            } catch (ActionFailure $e) {
                $this->logOutcome('action.stateFailed', $id, $call, 'unknown', $e->getMessage());

                return ActionAnswer::of(200, ['state' => ActionState::UNAVAILABLE]);
            }
        });
    }

    /**
     * The states of one action for several items of a list (X-10): the integration is asked once for those the
     * current snapshot holds; the others are left out of the answer. If the integration fails, every item is
     * unavailable and the log gets one line, without an item.
     */
    public function states(AuthRequest $request, StatesCall $call): ActionAnswer
    {
        if ($this->gate->refuse($request) !== null) {
            return ActionAnswer::of(403);
        }
        $target = $this->catalog->find($call->action);
        if ($target === null || $target[1]->layer !== $call->layer->value) {
            return ActionAnswer::of(404, ['error' => 'unknown']);
        }
        [$id, $description, $integration] = $target;
        $subjects = [];
        foreach ($this->items->findAll($call->layer, $call->scope, $call->itemIds) as $itemId => $item) {
            if ($item->get('kind')->string() === $description->kind) {
                $subjects[$itemId] = new ActionSubject($call->layer, $call->scope, $item, $request->cookies, $request->pageUrl);
            }
        }
        if ($subjects === []) {
            return ActionAnswer::of(200, ['states' => new \stdClass()]);
        }
        $ids = array_map(strval(...), array_keys($subjects));
        try {
            $states = $integration->states($call->action, array_values($subjects));
            if (count($states) !== count($ids)) {
                throw new ActionFailure('states: one per item expected');
            }
            $bodies = array_map(self::stateBody(...), $states);
        } catch (ActionFailure $e) {
            $this->log->log('warning', 'action.stateFailed', ['integration' => $id, 'action' => $call->action, 'layer' => $call->layer->value, 'outcome' => 'unknown', 'cause' => $e->getMessage()]);
            $bodies = array_fill(0, count($ids), ['state' => ActionState::UNAVAILABLE]);
        }

        return ActionAnswer::of(200, ['states' => (object) array_combine($ids, $bodies)]);
    }

    public function preview(AuthRequest $request, ActionCall $call): ActionAnswer
    {
        return $this->with($request, $call, function (string $id, Integration $integration, ActionSubject $subject) use ($call): ActionAnswer {
            try {
                $preview = $integration->preview($call->action, $subject);

                return ActionAnswer::of(200, ['title' => $preview->title, 'lines' => $preview->lines] + ($preview->runnable ? [] : ['runnable' => false]));
            } catch (ActionFailure $e) {
                $this->logOutcome('action.previewFailed', $id, $call, 'failed', $e->getMessage());

                return ActionAnswer::of(502, ['error' => 'failed']);
            }
        });
    }

    public function run(AuthRequest $request, ActionCall $call): ActionAnswer
    {
        return $this->with($request, $call, function (string $id, Integration $integration, ActionSubject $subject) use ($call): ActionAnswer {
            try {
                // An action with nothing to carry out is refused before the plugin is asked to carry it out (X-04.AC11).
                if (!$integration->preview($call->action, $subject)->runnable) {
                    $this->logOutcome('action.refused', $id, $call, 'refused', 'nothing to carry out');

                    return ActionAnswer::of(403, ['error' => 'refused']);
                }
                $result = $integration->run($call->action, $subject);
                $body = self::stateBody($result);
            } catch (ActionFailure $e) {
                $this->logOutcome('action.failed', $id, $call, 'failed', $e->getMessage());

                return ActionAnswer::of(502, ['error' => 'failed']);
            }
            if ($result->state === ActionState::DONE) {
                $this->logOutcome('action.done', $id, $call, 'done');

                return ActionAnswer::of(200, $body);
            }
            $this->logOutcome('action.refused', $id, $call, 'refused');

            return ActionAnswer::of(403, $result->message === null ? ['error' => 'refused'] : ['error' => 'refused', 'message' => $result->message]);
        });
    }

    /**
     * The checks common to every call: admitted, known action for this layer, item in the snapshot.
     *
     * @param \Closure(string, Integration, ActionSubject): ActionAnswer $then
     */
    private function with(AuthRequest $request, ActionCall $call, \Closure $then): ActionAnswer
    {
        if ($this->gate->refuse($request) !== null) {
            return ActionAnswer::of(403);
        }
        $target = $this->catalog->find($call->action);
        if ($target === null || $target[1]->layer !== $call->layer->value) {
            return ActionAnswer::of(404, ['error' => 'unknown']);
        }
        $item = $this->items->find($call->layer, $call->scope, $call->itemId);
        if ($item === null || $item->get('kind')->string() !== $target[1]->kind) {
            return ActionAnswer::of(404, ['error' => 'gone']);
        }

        return $then($target[0], $target[2], self::subject($call, $item, $request));
    }

    private static function subject(ActionCall $call, Decoded $item, AuthRequest $request): ActionSubject
    {
        return new ActionSubject($call->layer, $call->scope, $item, $request->cookies, $request->pageUrl);
    }

    /**
     * The state as the browser gets it; a done one with the parts of its result it has (X-03, X-04).
     *
     * @return array<string, mixed>
     * @throws ActionFailure for a result link that is not http(s): the browser would open it
     */
    private static function stateBody(ActionState $state): array
    {
        if ($state->state !== ActionState::DONE) {
            return ['state' => $state->state];
        }
        if ($state->resultLink !== null && preg_match('#^https?://[^\s]+$#iD', $state->resultLink) !== 1) {
            throw new ActionFailure('result link is not http(s)');
        }

        return array_filter([
            'state' => ActionState::DONE,
            'confirmationMessage' => $state->confirmationMessage,
            'resultLink' => $state->resultLink,
            'linkText' => $state->linkText,
        ], static fn(mixed $part): bool => $part !== null);
    }

    private function logOutcome(string $event, string $integration, ActionCall $call, string $outcome, ?string $cause = null): void
    {
        $context = ['integration' => $integration, 'action' => $call->action, 'layer' => $call->layer->value, 'item' => $call->itemId, 'outcome' => $outcome];
        if ($cause !== null) {
            $context['cause'] = $cause;
        }
        $this->log->log($outcome === 'done' ? 'info' : 'warning', $event, $context);
    }
}
