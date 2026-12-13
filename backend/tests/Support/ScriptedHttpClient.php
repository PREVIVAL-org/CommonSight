<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\Http\HttpFailure;
use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Port\HttpClient;

/** HTTP client that answers the requests in turn with the given answers and records every request. */
final class ScriptedHttpClient implements HttpClient
{
    /** @var list<HttpRequest> */
    public array $requests = [];
    /** @var list<string|array{FailureKind, string}> */
    private array $answers;

    /** @param string|array{FailureKind, string} ...$answers a body (HTTP 200) or a failure with its reason */
    public function __construct(string|array ...$answers)
    {
        $this->answers = array_values($answers);
    }

    /** @param string|array{FailureKind, string} $answer */
    public function then(string|array $answer): self
    {
        $this->answers[] = $answer;

        return $this;
    }

    public function fetchAll(array $requests): array
    {
        $results = [];
        foreach ($requests as $request) {
            $this->requests[] = $request;
            $answer = array_shift($this->answers) ?? [FailureKind::ClientError, 'HTTP 404 (no answer scripted)'];
            $results[] = is_string($answer) ? new HttpResponse($request, 200, $answer) : new HttpFailure($request, $answer[0], $answer[1]);
        }

        return $results;
    }
}
