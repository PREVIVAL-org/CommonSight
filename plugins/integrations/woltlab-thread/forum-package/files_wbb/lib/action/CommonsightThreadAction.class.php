<?php

namespace wbb\action;

use wbb\system\commonsight\CallRefused;
use wbb\system\commonsight\SessionUser;
use wbb\system\commonsight\SignedCall;
use wbb\system\commonsight\ThreadKeeper;
use wcf\action\AbstractAction;

/**
 * The forum side of the CommonSight integration `woltlab-thread` (REQUIREMENTS X-WT-02): CommonSight calls it server
 * to server at `index.php?commonsight-thread/` with a signed JSON body.
 *
 *   {"op": "state",  "board": 69, "session": "<session cookie>", "key": "<scope>|<layer>|<item id>"}
 *   {"op": "states", "board": 69, "session": "<session cookie or empty>", "keys": ["<key>", ...]}  (X-WT-13, at most 50)
 *   {"op": "create", ..., "title": "...", "paragraphs": [{"text": "...", "link": {"text": "...", "href": "..."}, "label": "..."}]}
 *   ("label": the beginning of the text that is written in bold, X-WT-15; optional, as is "link")
 *
 * Answers `states` with 200 and {"states": {"<key>": {"state", "link"?, "reason"?}, ...}}, the others with 200 and
 * {"state": "available" | "done" | "unavailable" | "refused", "link"?, "reason"?}; a call that is not signed right
 * gets 401, anything malformed 400, a package without secret 503.
 */
final class CommonsightThreadAction extends AbstractAction
{
    private const MAX_KEYS = 50;

    /** @inheritDoc */
    public function execute()
    {
        parent::execute();

        try {
            $call = SignedCall::fromRequest();
            if ($call->string('op') === 'states') {
                // The states of the cards of a list (X-WT-13), also for a visitor without a session.
                $user = $call->text('session') === '' ? null : SessionUser::resolve($call->text('session'));
                $states = ThreadKeeper::states($call->int('board'), $call->strings('keys', self::MAX_KEYS), $user);
                $this->respond(200, ['states' => (object) $states]);
            }
            $user = SessionUser::resolve($call->string('session'));
            $keeper = new ThreadKeeper($call->int('board'), $call->string('key'));
            $answer = match ($call->string('op')) {
                'state' => $keeper->state($user),
                'create' => $keeper->create($user, $call->string('title'), $call->paragraphs()),
                default => throw new CallRefused(400, 'unknown op'),
            };
            $this->respond(200, $answer);
        } catch (CallRefused $refused) {
            $this->respond($refused->status, ['error' => $refused->getMessage()]);
        }
    }

    /** @param array<string, mixed> $body */
    private function respond(int $status, array $body): never
    {
        \http_response_code($status);
        \header('Content-Type: application/json; charset=utf-8');
        \header('Cache-Control: no-store');
        echo \json_encode($body, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

        exit;
    }
}
