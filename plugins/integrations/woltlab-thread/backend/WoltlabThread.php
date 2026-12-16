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

        return $this->stateOf($this->forum->ask(['op' => 'state', 'session' => $session, 'key' => $this->key($subject)]));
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
        $answer = $this->forum->ask([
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

    private function session(ActionSubject $subject): ?string
    {
        $cookie = $subject->cookies[$this->settings->cookie] ?? '';

        return $cookie === '' ? null : $cookie;
    }

    /** The key of the warning (X-WT-04): scope, layer and item id, stable across updates of the warning. */
    private function key(ActionSubject $subject): string
    {
        return $subject->scope->value . '|' . $subject->layer->value . '|' . ($subject->item->get('id')->string() ?? '');
    }
}
