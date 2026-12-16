<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

use CommonSight\Model\Decoded;
use CommonSight\Port\HttpClient;

/** What the core lends an integration: its settings from config.php, validated by it, and the HTTP client of the core. */
final readonly class IntegrationEnvironment
{
    public function __construct(public Decoded $settings, public HttpClient $http) {}
}
