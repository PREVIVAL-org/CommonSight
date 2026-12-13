<?php

declare(strict_types=1);

namespace CommonSight\Sdk\LanguageModel;

/**
 * Entry point of a language model API package (plugins/models/<api>/plugin.php, F-21): describes the API and creates it
 * for the model and settings of config.php (`languageModel`). Needs a constructor without parameters, because the core
 * creates it from the generated registry.
 */
interface ModelApiFactory
{
    public function describe(): ModelApiDescription;

    /** @throws \InvalidArgumentException for invalid settings, starting with the name of the setting */
    public function create(ModelApiEnvironment $environment): ModelApi;
}
