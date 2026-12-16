<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

/**
 * Entry point of an integration package (plugins/integrations/<id>/plugin.php; X-01): describes its actions without
 * any service and creates the integration with its settings from config.php (`integrations.<id>.settings`). Needs a
 * constructor without parameters, because the core creates it from the generated registry.
 */
interface IntegrationFactory
{
    public function describe(): IntegrationDescription;

    /** @throws \InvalidArgumentException for invalid settings, starting with the name of the setting; a configuration error */
    public function create(IntegrationEnvironment $environment): Integration;
}
