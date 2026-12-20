<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Decoded;

/**
 * The settings of the integration from config.php (X-WT-01): address of the forum (the WoltLab Burning Board app,
 * ending with `/`), id of the board, the secret shared with the forum package, and the name of the forum's session
 * cookie. Optional `advisoryBoard`: the board for the threads of IT security entries; without it the integration
 * offers nothing for them (X-WT-10).
 */
final readonly class ForumSettings
{
    private const MIN_SECRET = 32;

    private function __construct(
        public string $forumUrl,
        public int $board,
        public string $secret,
        public string $cookie,
        public ?int $advisoryBoard = null,
    ) {}

    /** @throws \InvalidArgumentException naming the setting first */
    public static function from(Decoded $settings): self
    {
        $url = $settings->get('forumUrl')->string() ?? '';
        if (preg_match('#^https://[^\s?\#]+/$#iD', $url) !== 1) {
            throw new \InvalidArgumentException('forumUrl: the https address of the forum, ending with /');
        }
        $board = $settings->get('board')->int() ?? 0;
        if ($board < 1) {
            throw new \InvalidArgumentException('board: the id of the board, a positive number');
        }
        $secret = $settings->get('secret')->string() ?? '';
        if (strlen($secret) < self::MIN_SECRET) {
            throw new \InvalidArgumentException('secret: at least ' . self::MIN_SECRET . ' characters, the same as in the forum package');
        }
        $cookie = $settings->get('cookie')->string() ?? '';
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $cookie) !== 1) {
            throw new \InvalidArgumentException('cookie: the name of the forum\'s session cookie, e.g. wsc_user_session');
        }

        $advisoryBoard = $settings->get('advisoryBoard');
        if (!$advisoryBoard->isNull() && ($advisoryBoard->int() ?? 0) < 1) {
            throw new \InvalidArgumentException('advisoryBoard: the id of the board for IT security entries, a positive number');
        }

        return new self($url, $board, $secret, $cookie, $advisoryBoard->int());
    }
}
