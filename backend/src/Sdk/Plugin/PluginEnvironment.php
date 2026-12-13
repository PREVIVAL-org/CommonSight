<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Plugin;

use CommonSight\Port\HttpClient;
use CommonSight\Port\LanguageModel;
use CommonSight\Port\PluginData;
use CommonSight\Port\PluginStore;
use CommonSight\Port\XmlEntryReader;
use CommonSight\Sdk\LanguageModel\NoLanguageModel;
use CommonSight\Sdk\Layer\LayerSettings;

/**
 * The services the core lends to one plugin, each scoped to that plugin; handed over once when the plugin is created.
 * Inside the plugin its parts receive only what they need through their constructors.
 */
final readonly class PluginEnvironment
{
    public function __construct(
        /** HTTPS only, limits of this source, run budget, user agent, retry; stamps the source id itself */
        public HttpClient $http,
        public PluginStore $store,
        /** only the secrets the source declared */
        public Secrets $secrets,
        public XmlEntryReader $xml,
        public PluginData $data,
        /** the language model of the configuration (F-21); answers "not available" when none is configured */
        public LanguageModel $languageModel = new NoLanguageModel(),
        /** the validated settings of the source's layer, as far as a source reads them (e.g. news: modelScope) */
        public LayerSettings $layerSettings = new LayerSettings(),
    ) {}
}
