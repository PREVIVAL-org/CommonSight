<?php

declare(strict_types=1);

// Actions of the integrations (REQUIREMENTS X-05). The webroot only contains api/action.php, which includes this file.
// Only for visitors the start page admits; nothing about the visitor goes to fetcher.log.

use CommonSight\Entry\ActionEndpoint;
use CommonSight\Entry\ActionEndpointFactory;
use CommonSight\Entry\ConfigLoader;
use CommonSight\Infrastructure\Contract\GeneratedData;

require dirname(__DIR__) . '/vendor/autoload.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

try {
    $config = (new ConfigLoader())->load(null, dirname(__DIR__));
    $endpoint = (new ActionEndpointFactory($config, new GeneratedData(dirname(__DIR__) . '/generated')))->endpoint();
    $body = (string) file_get_contents('php://input', false, null, 0, ActionEndpoint::MAX_BYTES + 1);
    $answer = $endpoint->answer($_SERVER, $_COOKIE, $_GET, $body);
    http_response_code($answer->status);
    foreach ($answer->headers as $name => $value) {
        header($name . ': ' . $value);
    }
    if ($answer->body !== null) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($answer->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
} catch (\Throwable $e) {
    error_log('[commonsight] action: ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
}
