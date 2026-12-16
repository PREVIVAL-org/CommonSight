<?php

declare(strict_types=1);

namespace CommonSight\Config;

/** An active integration (X-01): its id (a package in plugins/integrations/) and its settings, checked by it. */
final readonly class IntegrationSettings
{
    /** @param array<mixed> $settings */
    public function __construct(public string $id, public array $settings = []) {}
}
