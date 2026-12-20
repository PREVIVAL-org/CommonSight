<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Application\ActionCatalog;
use CommonSight\Config\ConfigError;
use CommonSight\Config\IntegrationSettings;
use CommonSight\Infrastructure\Plugin\PluginDiscovery;
use CommonSight\Model\Decoded;
use CommonSight\Port\HttpClient;
use CommonSight\Sdk\Integration\ActionChoice;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\IntegrationAction;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Sdk\Integration\IntegrationFactory;

/** Creates the integrations that config.php names (`integrations`) with their settings, and their actions (X-01). */
final class IntegrationLoader
{
    /** @param array<string, array{kind: string, factory: string, dir: string}> $plugins the generated plugin registry */
    public function __construct(private readonly array $plugins, private readonly ?HttpClient $http = null) {}

    /**
     * @param list<IntegrationSettings> $integrations
     * @throws ConfigError for an unknown integration, settings it refuses or two integrations with the same action
     */
    public function catalog(array $integrations): ActionCatalog
    {
        $created = [];
        foreach ($integrations as $settings) {
            $factory = $this->factory($settings->id);
            try {
                $created[$settings->id] = [$this->offered($factory, $settings), $factory->create(new IntegrationEnvironment(Decoded::of($settings->settings), $this->http ?? throw new \LogicException('integrations need the HTTP client')))];
            } catch (\InvalidArgumentException $e) {
                throw new ConfigError(sprintf('integrations.%s.settings.%s', $settings->id, $e->getMessage()), 0, $e);
            }
        }
        try {
            return ActionCatalog::of($created);
        } catch (\InvalidArgumentException $e) {
            throw new ConfigError('integrations: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * The actions as the status names them, from the descriptions and the settings alone: no integration is created.
     *
     * @param list<IntegrationSettings> $integrations
     * @return list<IntegrationAction>
     * @throws ConfigError for an unknown integration or settings it refuses
     */
    public function actions(array $integrations): array
    {
        $actions = [];
        foreach ($integrations as $settings) {
            try {
                $offered = $this->offered($this->factory($settings->id), $settings);
            } catch (\InvalidArgumentException $e) {
                throw new ConfigError(sprintf('integrations.%s.settings.%s', $settings->id, $e->getMessage()), 0, $e);
            }
            foreach ($offered as $action) {
                $actions[] = new IntegrationAction($settings->id, $action);
            }
        }

        return $actions;
    }

    /**
     * The described actions the integration offers with these settings (ActionChoice); all of them without a choice.
     *
     * @return list<ActionDescription>
     * @throws \InvalidArgumentException for settings the factory refuses
     */
    private function offered(IntegrationFactory $factory, IntegrationSettings $settings): array
    {
        $actions = $factory->describe()->actions;
        if (!$factory instanceof ActionChoice) {
            return $actions;
        }
        $ids = $factory->offered(Decoded::of($settings->settings));

        return array_values(array_filter($actions, static fn(ActionDescription $action): bool => in_array($action->id, $ids, true)));
    }

    private function factory(string $id): IntegrationFactory
    {
        $known = array_keys(array_filter($this->plugins, static fn(array $p): bool => $p['kind'] === PluginDiscovery::INTEGRATION));
        if (!in_array($id, $known, true)) {
            throw new ConfigError(sprintf('integrations.%s: unknown integration (known: %s)', $id, $known === [] ? 'none' : implode(', ', $known)));
        }
        $factory = new ($this->plugins[$id]['factory'])();
        if (!$factory instanceof IntegrationFactory) {
            throw new \RuntimeException('Plugin ' . $id . ': not a ' . IntegrationFactory::class . ' (rebuild with bin/build-contract.php)');
        }

        return $factory;
    }
}
