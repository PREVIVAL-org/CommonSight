<?php

namespace wbb\system\commonsight;

use wbb\data\board\Board;
use wbb\data\board\BoardCache;
use wbb\data\thread\Thread;
use wbb\data\thread\ThreadAction;
use wcf\data\user\User;
use wcf\system\html\input\HtmlInputProcessor;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * One thread per warning in the board (X-WT-04), created in the name of the user with the means of the forum itself
 * (X-WT-02: ThreadAction keeps counters, notifications and search index right), only for a user who may start threads
 * there (X-WT-03) and at most 10 per user and hour (X-WT-09). The table wcf1_commonsight_thread remembers which thread
 * belongs to which warning; a deleted or trashed thread frees the warning again.
 */
final class ThreadKeeper
{
    private const LIMIT = 10;
    private const LIMIT_PERIOD = 3600;
    private const LOCK_WAIT = 10;
    private const MAX_TITLE = 255;
    private const MAX_LABEL = 60;

    private readonly string $key;

    public function __construct(private readonly int $boardID, string $warningKey)
    {
        $this->key = \hash('sha256', $warningKey);
    }

    /** @return array<string, string> */
    public function state(?User $user): array
    {
        $thread = $this->thread();
        if ($thread !== null) {
            return ['state' => 'done', 'link' => $thread->getLink()];
        }
        if ($user === null) {
            return ['state' => 'unavailable', 'reason' => 'session'];
        }

        return $this->board($user) === null ? ['state' => 'unavailable', 'reason' => 'permission'] : ['state' => 'available'];
    }

    /**
     * The states of several warnings in one call (X-WT-13), each as state() would answer it; whether the user may
     * start threads in the board is checked once.
     *
     * @param list<string> $warningKeys
     * @return array<string, array<string, string>> by key
     */
    public static function states(int $boardID, array $warningKeys, ?User $user): array
    {
        $may = null;
        $states = [];
        foreach ($warningKeys as $warningKey) {
            $keeper = new self($boardID, $warningKey);
            $thread = $keeper->thread();
            if ($thread !== null) {
                $states[$warningKey] = ['state' => 'done', 'link' => $thread->getLink()];
            } elseif ($user === null) {
                $states[$warningKey] = ['state' => 'unavailable', 'reason' => 'session'];
            } else {
                $may ??= $keeper->board($user) !== null;
                $states[$warningKey] = $may ? ['state' => 'available'] : ['state' => 'unavailable', 'reason' => 'permission'];
            }
        }

        return $states;
    }

    /**
     * @param list<array{text: string, linkText: ?string, href: ?string, label?: ?string}> $paragraphs
     * @return array<string, string>
     */
    public function create(?User $user, string $title, array $paragraphs): array
    {
        if ($user === null) {
            return ['state' => 'refused', 'reason' => 'session'];
        }
        $this->lock();
        try {
            $thread = $this->thread();
            if ($thread !== null) {
                return ['state' => 'done', 'link' => $thread->getLink()];
            }
            $board = $this->board($user);
            if ($board === null) {
                return ['state' => 'refused', 'reason' => 'permission'];
            }
            if ($this->createdLastHour($user) >= self::LIMIT) {
                return ['state' => 'refused', 'reason' => 'limit'];
            }
            $thread = $this->post($board, $user, $title, $paragraphs);
            $this->remember($thread, $user);

            return ['state' => 'done', 'link' => $thread->getLink()];
        } finally {
            $this->unlock();
        }
    }

    /** The thread of the warning, unless it was deleted or moved to the trash. */
    private function thread(): ?Thread
    {
        $sql = "SELECT      threadID
                FROM        wcf" . WCF_N . "_commonsight_thread
                WHERE       warningKey = ?
                ORDER BY    creationID DESC";
        $statement = WCF::getDB()->prepareStatement($sql, 1);
        $statement->execute([$this->key]);
        $threadID = (int) $statement->fetchSingleColumn();
        if ($threadID === 0) {
            return null;
        }
        $thread = new Thread($threadID);

        return $thread->threadID && !$thread->isDeleted ? $thread : null;
    }

    /** The board, if the user exists, is not banned and may start threads there; checked as that user. */
    private function board(User $user): ?Board
    {
        if ($user->banned) {
            return null;
        }
        WCF::getSession()->changeUser($user, true);
        $board = BoardCache::getInstance()->getBoard($this->boardID);
        if ($board === null || !$board->isBoard() || !$board->canStartThread()) {
            return null;
        }

        return $board;
    }

    private function createdLastHour(User $user): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . WCF_N . "_commonsight_thread
                WHERE   userID = ?
                    AND time > ?";
        $statement = WCF::getDB()->prepareStatement($sql);
        $statement->execute([$user->userID, \TIME_NOW - self::LIMIT_PERIOD]);

        return (int) $statement->fetchSingleColumn();
    }

    /** @param list<array{text: string, linkText: ?string, href: ?string}> $paragraphs */
    private function post(Board $board, User $user, string $title, array $paragraphs): Thread
    {
        $processor = new HtmlInputProcessor();
        $processor->process(self::html($paragraphs), 'com.woltlab.wbb.post', 0);
        $disabled = $board->getPermission('canStartThreadWithoutModeration') ? 0 : 1;
        $action = new ThreadAction([], 'create', [
            'data' => [
                'boardID' => $board->boardID,
                'languageID' => null,
                'topic' => \mb_substr(StringUtil::trim($title), 0, self::MAX_TITLE),
                'time' => \TIME_NOW,
                'userID' => $user->userID,
                'username' => $user->username,
                'isDisabled' => $disabled,
            ],
            'board' => $board,
            'postData' => ['isDisabled' => $disabled],
            'tags' => [],
            'subscribeThread' => false,
            'htmlInputProcessor' => $processor,
        ]);

        return $action->executeAction()['returnValues'];
    }

    /**
     * The first post as HTML: one paragraph each, text and link text escaped, so markup of a source shows as written;
     * only http(s) links. The label of a field, the beginning of its text, is bold (X-WT-15).
     *
     * @param list<array{text: string, linkText: ?string, href: ?string, label?: ?string}> $paragraphs
     */
    private static function html(array $paragraphs): string
    {
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $text = self::labelled($paragraph['text'], $paragraph['label'] ?? null);
            $href = $paragraph['href'];
            if ($href !== null && \preg_match('#^https?://[^\s"<>]+$#iD', $href) === 1) {
                $text .= '<a href="' . StringUtil::encodeHTML($href) . '">' . StringUtil::encodeHTML((string) $paragraph['linkText']) . '</a>';
            }
            $html .= '<p>' . $text . '</p>';
        }

        return $html;
    }

    /**
     * The escaped text, its label in bold. A label that is not the beginning of the text, is longer than a label can
     * be, or holds markup or a line break is ignored: the text is then written as without one.
     */
    private static function labelled(string $text, ?string $label): string
    {
        $plain = static fn(string $part): string => \nl2br(StringUtil::encodeHTML($part), false);
        if (
            $label === null || $label === '' || \mb_strlen($label) > self::MAX_LABEL
            || !\str_starts_with($text, $label) || \preg_match('/[<>&\r\n]/', $label) === 1
        ) {
            return $plain($text);
        }

        return '<strong>' . StringUtil::encodeHTML($label) . '</strong>' . $plain(\substr($text, \strlen($label)));
    }

    private function remember(Thread $thread, User $user): void
    {
        $sql = "INSERT INTO wcf" . WCF_N . "_commonsight_thread
                            (warningKey, threadID, userID, time)
                VALUES      (?, ?, ?, ?)";
        WCF::getDB()->prepareStatement($sql)->execute([$this->key, $thread->threadID, $user->userID, \TIME_NOW]);
    }

    /** Two users at the same time get one thread (X-WT-04): the second waits and then finds the first's. */
    private function lock(): void
    {
        $statement = WCF::getDB()->prepareStatement("SELECT GET_LOCK(?, ?)");
        $statement->execute([$this->lockName(), self::LOCK_WAIT]);
        if ((int) $statement->fetchSingleColumn() !== 1) {
            throw new CallRefused(503, 'warning is locked');
        }
    }

    private function unlock(): void
    {
        WCF::getDB()->prepareStatement("SELECT RELEASE_LOCK(?)")->execute([$this->lockName()]);
    }

    private function lockName(): string
    {
        return 'commonsight_thread_' . \substr($this->key, 0, 40);
    }
}
