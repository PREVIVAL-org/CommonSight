<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Http\RequestBody;
use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Sdk\LanguageModel\ModelApi;

/** An API for the core tests: the question goes as JSON to api.example.org, the body of the answer is the answer. */
final class EchoModelApi implements ModelApi
{
    public function request(ModelQuestion $question): HttpRequest
    {
        return (new HttpRequest('https://api.example.org/v1/ask', 'application/json', 'language-model'))
            ->withBody(RequestBody::json((string) json_encode(['instruction' => $question->instruction, 'input' => $question->input])));
    }

    public function read(HttpResponse $response): ModelAnswer
    {
        $data = json_decode($response->body, true);

        return is_array($data) ? ModelAnswer::answered($data) : ModelAnswer::unavailable('no JSON');
    }
}
