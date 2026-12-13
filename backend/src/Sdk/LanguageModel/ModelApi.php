<?php

declare(strict_types=1);

namespace CommonSight\Sdk\LanguageModel;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;

/**
 * One API of language models (plugins/models/<api>, F-21): how a question becomes a request of that API and how its
 * answer is read. Pure: the core sends the request through its HTTP client, keeps the limits and logs the failures.
 */
interface ModelApi
{
    /** The request of the question; access data go into secret headers or parameters, never into the body. */
    public function request(ModelQuestion $question): HttpRequest;

    /**
     * The answer as decoded JSON; "not available" with its cause for a refusal, a cut-off answer or one without JSON.
     * Whether the data match the schema of the question is checked by the core.
     */
    public function read(HttpResponse $response): ModelAnswer;
}
