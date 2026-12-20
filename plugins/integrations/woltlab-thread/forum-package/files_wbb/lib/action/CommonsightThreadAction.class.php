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
 *   {"op": "create", ..., "title": "...", "paragraphs": [{"text": "...", "link": {"text": "...", "href": "..."}}]}
 *
 * Answers with 200 and {"state": "available" | "done" | "unavailable" | "refused", "link"?, "reason"?}; a call that
 * is not signed right gets 401, anything malformed 400, a package without secret 503.
 */
final class CommonsightThreadAction extends AbstractAction
{
    /** @inheritDoc */
    public function execute()
    {
        parent::execute();

        try {
            $call = SignedCall::fromRequest();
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

    /** @param array<string, string> $body */
    private function respond(int $status, array $body): void
    {
        \http_response_code($status);
        \header('Content-Type: application/json; charset=utf-8');
        \header('Cache-Control: no-store');
        echo \json_encode($body, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

        exit;
    }
}
