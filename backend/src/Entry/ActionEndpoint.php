<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Application\ActionDesk;
use CommonSight\Domain\Action\ActionCallParser;
use CommonSight\Model\Decoded;

/**
 * The actions of the integrations at `api/action.php` (X-05): `GET ?op=state|preview&action=…&layer=…&scope=…&item=…`
 * and carrying out as `POST` with a small JSON body from the own site; a `POST` with op `states` asks the states of
 * several items (X-10). Without an active integration there is no endpoint (404).
 */
final class ActionEndpoint
{
    public const MAX_BYTES = 16_384;

    public function __construct(private readonly ?ActionDesk $desk, private readonly ActionCallParser $parser = new ActionCallParser()) {}

    /**
     * @param array<mixed> $server
     * @param array<mixed> $cookies
     * @param array<mixed> $query
     * @param string $body at most MAX_BYTES + 1 bytes of the request body
     */
    public function answer(array $server, array $cookies, array $query, string $body): EndpointAnswer
    {
        $request = Decoded::of($server);
        $method = $request->get('REQUEST_METHOD')->string() ?? 'GET';
        $op = $method === 'POST' ? 'run' : (Decoded::of($query)->get('op')->string() ?? '');
        if ($this->desk === null) {
            return new EndpointAnswer(404);
        }
        $refusal = $this->refusal($method, $op, $request->get('HTTP_SEC_FETCH_SITE')->string(), $request->get('CONTENT_TYPE')->string(), $body);
        if ($refusal !== null) {
            return $refusal;
        }
        $visitor = VisitorRequest::of($cookies, PageAddress::of($request));
        try {
            // A POST with op `states` asks the states of the cards of a list (X-10); any other POST carries out.
            $states = $method === 'POST' ? $this->parser->statesFromBody($body) : null;
            if ($states !== null) {
                $answer = $this->desk->states($visitor, $states);

                return new EndpointAnswer($answer->status, [], $answer->body);
            }
            $call = $method === 'POST' ? $this->parser->fromBody($body) : $this->parser->fromQuery(Decoded::of($query));
        } catch (\InvalidArgumentException) {
            return new EndpointAnswer(400, [], ['error' => 'invalid']);
        }
        $answer = match ($op) {
            'state' => $this->desk->state($visitor, $call),
            'preview' => $this->desk->preview($visitor, $call),
            'run' => $this->desk->run($visitor, $call),
            default => null,
        };

        return $answer === null ? new EndpointAnswer(400, [], ['error' => 'invalid']) : new EndpointAnswer($answer->status, [], $answer->body);
    }

    /** Wrong method, a foreign site, a POST that is not JSON or a body too large: refused before anything is read. */
    private function refusal(string $method, string $op, ?string $site, ?string $contentType, string $body): ?EndpointAnswer
    {
        return match (true) {
            ($method === 'GET' && $op === 'run') || !in_array($method, ['GET', 'POST'], true) => new EndpointAnswer(405, ['Allow' => $op === 'run' ? 'POST' : 'GET, POST']),
            // From a foreign site, with the visitor's cookies; old browsers without the header pass.
            $site !== null && $site !== 'same-origin' => new EndpointAnswer(403),
            // A foreign page can send a form (text/plain) without asking the browser first, but no JSON: for old browsers.
            $method === 'POST' && !str_starts_with(strtolower(trim($contentType ?? '')), 'application/json') => new EndpointAnswer(415),
            strlen($body) > self::MAX_BYTES => new EndpointAnswer(413),
            default => null,
        };
    }
}
