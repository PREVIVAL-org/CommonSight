<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Msg;
use CommonSight\Sdk\Integration\ActionFailure;
use CommonSight\Sdk\Integration\ActionPreview;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Sdk\Integration\Integration;

/**
 * A forum thread for a warning (REQUIREMENTS 13.2). Who acts is the forum's business: the plugin hands the forum's
 * session cookie to the forum package, which resolves it to the user (X-WT-01), checks the permission (X-WT-03), keeps
 * one thread per warning (X-WT-04) and the limit (X-WT-09). Without the cookie the action is `unavailable`.
 */
final class WoltlabThread implements Integration
{
    /** The scope in the key of every IT security entry (X-WT-16). */
    private const ADVISORY_KEY_SCOPE = 'DE';

    public function __construct(
        private ForumClient $forum,
        private ForumSettings $settings,
        private ThreadWriter $writer = new ThreadWriter(),
    ) {}

    public function state(string $action, ActionSubject $subject): ActionState
    {
        $session = $this->session($subject);
        if ($session === null) {
            return ActionState::unavailable();
        }

        return $this->stateOf($this->forum->ask($this->board($action) + ['op' => 'state', 'session' => $session, 'key' => $this->key($subject)]));
    }

    /**
     * One call to the forum for all items (X-WT-13), also without a session: the thread of an item is told to
     * everybody (X-WT-04). An item the forum does not answer is unavailable.
     */
    public function states(string $action, array $subjects): array
    {
        $keys = array_map($this->key(...), $subjects);
        $answers = $this->forum->askStates(
            $this->board($action)['board'] ?? $this->settings->board,
            $this->session($subjects[0]) ?? '',
            $keys,
        );

        return array_map(fn(string $key): ActionState => isset($answers[$key]) ? $this->stateOf($answers[$key]) : ActionState::unavailable(), $keys);
    }

    public function preview(string $action, ActionSubject $subject): ActionPreview
    {
        $draft = $this->writer->draft($subject);

        return new ActionPreview($draft->title, $draft->lines());
    }

    public function run(string $action, ActionSubject $subject): ActionState
    {
        $session = $this->session($subject);
        if ($session === null) {
            return ActionState::unavailable(new Msg('integration.woltlab-thread.refused.permission'));
        }
        $draft = $this->writer->draft($subject);
        $answer = $this->forum->ask($this->board($action) + [
            'op' => 'create',
            'session' => $session,
            'key' => $this->key($subject),
            'title' => $draft->title,
            'paragraphs' => $draft->paragraphs,
        ]);
        if ($answer->state === 'available') {
            throw new ActionFailure('forum package: created nothing');
        }

        return $this->stateOf($answer);
    }

    private function stateOf(ForumAnswer $answer): ActionState
    {
        return match ($answer->state) {
            'available' => ActionState::available(),
            'done' => ActionState::done(
                $answer->link,
                new Msg('integration.woltlab-thread.open'),
                new Msg('integration.woltlab-thread.created'),
            ),
            default => ActionState::unavailable(new Msg($answer->reason === 'limit'
                ? 'integration.woltlab-thread.refused.limit'
                : 'integration.woltlab-thread.refused.permission')),
        };
    }

    /**
     * The board of the action, where it is not the board of the warnings (X-WT-10).
     *
     * @return array{board?: int}
     */
    private function board(string $action): array
    {
        return $action === WoltlabThreadFactory::ADVISORY_THREAD && $this->settings->advisoryBoard !== null
            ? ['board' => $this->settings->advisoryBoard]
            : [];
    }

    private function session(ActionSubject $subject): ?string
    {
        $cookie = $subject->cookies[$this->settings->cookie] ?? '';

        return $cookie === '' ? null : $cookie;
    }

    /**
     * The key of the warning (X-WT-04): scope, layer and item id, stable across updates of the warning. An IT security
     * entry is the same in every country (Q-IT-18) and gets one thread for all of them: its key names DE whatever
     * country it is shown for, as the keys of the entries did before the countries shared them (X-WT-16).
     */
    private function key(ActionSubject $subject): string
    {
        $scope = $subject->item->get('kind')->string() === 'advisory' ? self::ADVISORY_KEY_SCOPE : $subject->scope->value;

        return $scope . '|' . $subject->layer->value . '|' . ($subject->item->get('id')->string() ?? '');
    }
}
