<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Application\ActionDesk;
use CommonSight\Application\SnapshotItems;
use CommonSight\Application\StartPageGate;
use CommonSight\Config\Config;
use CommonSight\Infrastructure\Contract\GeneratedData;
use CommonSight\Infrastructure\Storage\AtomicFile;
use CommonSight\Infrastructure\Storage\SnapshotFileReader;

/** Assembles `api/action.php` (X-05): without an active integration the endpoint answers 404 to everything. */
final class ActionEndpointFactory
{
    /** Time for one call, the other system included. */
    private const BUDGET_SEC = 20;

    public function __construct(private readonly Config $config, private readonly GeneratedData $data) {}

    /** @throws \CommonSight\Config\ConfigError */
    public function endpoint(): ActionEndpoint
    {
        if ($this->config->integrations === []) {
            return new ActionEndpoint(null);
        }
        $fetcher = new FetcherFactory($this->config, $this->data, 'action', microtime(true) + self::BUDGET_SEC);
        $catalog = (new IntegrationLoader($this->data->plugins(), $fetcher->http()))->catalog($this->config->integrations);
        $provider = (new AuthLoader($this->data))->provider($this->config->auth);
        $files = new AtomicFile();

        return new ActionEndpoint(new ActionDesk(
            new StartPageGate($provider, $fetcher->logger()),
            $catalog,
            new SnapshotItems($fetcher->stateReader(), new SnapshotFileReader($this->config->paths->data, $files)),
            $fetcher->logger(),
        ));
    }
}
