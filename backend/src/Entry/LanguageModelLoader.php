<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Config\ConfigError;
use CommonSight\Config\LanguageModelSettings;
use CommonSight\Infrastructure\Contract\GeneratedData;
use CommonSight\Infrastructure\Plugin\PluginDiscovery;
use CommonSight\Model\Decoded;
use CommonSight\Sdk\LanguageModel\ModelApi;
use CommonSight\Sdk\LanguageModel\ModelApiEnvironment;
use CommonSight\Sdk\LanguageModel\ModelApiFactory;

/** Creates the API of the language model that config.php names (`languageModel.model`) with its settings (F-21). */
final class LanguageModelLoader
{
    public function __construct(private readonly GeneratedData $data) {}

    /** @throws ConfigError for an unknown API or settings the API refuses */
    public function api(?LanguageModelSettings $settings): ?ModelApi
    {
        if ($settings === null) {
            return null;
        }
        $known = array_keys(array_filter($this->data->plugins(), static fn(array $p): bool => $p['kind'] === PluginDiscovery::MODEL));
        if (!in_array($settings->api, $known, true)) {
            throw new ConfigError(sprintf('languageModel.model: unknown API %s (known: %s)', $settings->api, $known === [] ? 'none' : implode(', ', $known)));
        }
        $factory = new ($this->data->plugins()[$settings->api]['factory'])();
        if (!$factory instanceof ModelApiFactory) {
            throw new \RuntimeException('Plugin ' . $settings->api . ': not a ' . ModelApiFactory::class . ' (rebuild with bin/build-contract.php)');
        }
        try {
            return $factory->create(new ModelApiEnvironment(Decoded::of($settings->settings), $settings->model));
        } catch (\InvalidArgumentException $e) {
            throw new ConfigError('languageModel.settings.' . $e->getMessage(), 0, $e);
        }
    }
}
