<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Decoded;
use CommonSight\Sdk\Integration\ActionFailure;

/**
 * What the forum package answered: `available`, `done` with the address of the thread, `unavailable` (no user, or
 * the user may not start threads) or `refused` (when carrying out: permission lost, or the limit of X-WT-09), with
 * the reason `session`, `permission` or `limit`.
 */
final readonly class ForumAnswer
{
    private const STATES = ['available', 'done', 'unavailable', 'refused'];
    private const REASONS = ['session', 'permission', 'limit'];

    private function __construct(public string $state, public ?string $link, public ?string $reason) {}

    /** @throws ActionFailure for anything else */
    public static function parse(string $body): self
    {
        try {
            $answer = Decoded::of(json_decode($body, true, 4, JSON_THROW_ON_ERROR));
        } catch (\JsonException) {
            throw new ActionFailure('forum package: answer is not JSON');
        }
        $state = $answer->get('state')->string();
        if (!in_array($state, self::STATES, true)) {
            throw new ActionFailure('forum package: unknown state');
        }
        $link = $answer->get('link')->string();
        if ($state === 'done' && ($link === null || preg_match('#^https://[^\s]+$#iD', $link) !== 1)) {
            throw new ActionFailure('forum package: done without an https link');
        }
        $reason = $answer->get('reason')->string();

        return new self($state, $state === 'done' ? $link : null, in_array($reason, self::REASONS, true) ? $reason : null);
    }
}
