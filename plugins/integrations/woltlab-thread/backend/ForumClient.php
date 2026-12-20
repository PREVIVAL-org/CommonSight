<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Http\HttpFailure;
use CommonSight\Model\Http\HttpRequest;
use CommonSight\Port\HttpClient;
use CommonSight\Sdk\Integration\ActionFailure;

/**
 * Calls the forum package server to server (X-WT-02): a POST with a JSON body to its controller
 * `index.php?commonsight-thread/`, signed with the shared secret over the time stamp and the body. The package refuses
 * a call with a wrong signature or a time stamp more than 5 minutes off.
 */
final class ForumClient
{
    public const PATH = 'index.php?commonsight-thread/';
    public const TIME_HEADER = 'X-CommonSight-Time';
    public const SIGNATURE_HEADER = 'X-CommonSight-Signature';

    /** @param \Closure(): int $now the current Unix time */
    public function __construct(private HttpClient $http, private ForumSettings $settings, private \Closure $now) {}

    /** The signature the package checks: HMAC-SHA256 over "<time>\n<body>", hex. */
    public static function signature(string $secret, string $time, string $body): string
    {
        return hash_hmac('sha256', $time . "\n" . $body, $secret);
    }

    /**
     * @param array<string, mixed> $call op, session, key and, to create, title and paragraphs; `board` when it is not
     *                                   the board of the warnings (X-WT-10), which is added here otherwise
     * @throws ActionFailure when the package is not reachable, refuses the call or answers anything unknown (X-WT-08)
     */
    public function ask(array $call): ForumAnswer
    {
        return ForumAnswer::parse($this->post($call));
    }

    /**
     * The states of several keys in one call (X-WT-13).
     *
     * @param list<string> $keys
     * @return array<string, ForumAnswer> by key; a key the package did not answer is missing
     * @throws ActionFailure as ask()
     */
    public function askStates(int $board, string $session, array $keys): array
    {
        return ForumAnswer::parseStates($this->post(['board' => $board, 'op' => 'states', 'session' => $session, 'keys' => $keys]));
    }

    /**
     * @param array<string, mixed> $call
     * @throws ActionFailure
     */
    private function post(array $call): string
    {
        $body = json_encode(['board' => $call['board'] ?? $this->settings->board] + $call, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $time = (string) ($this->now)();
        $request = HttpRequest::postJson($this->settings->forumUrl . self::PATH, $body, WoltlabThreadFactory::ID)
            ->withHeader(self::TIME_HEADER, $time)
            ->withSecretHeader(self::SIGNATURE_HEADER, self::signature($this->settings->secret, $time, $body));
        $response = $this->http->fetchAll([$request])[0];
        if ($response instanceof HttpFailure) {
            throw new ActionFailure('forum package: ' . $response->kind->value);
        }

        return $response->body;
    }
}
