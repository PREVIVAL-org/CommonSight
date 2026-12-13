<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ClaudeModel;

use CommonSight\Sdk\LanguageModel\ModelApi;
use CommonSight\Sdk\LanguageModel\ModelApiDescription;
use CommonSight\Sdk\LanguageModel\ModelApiEnvironment;
use CommonSight\Sdk\LanguageModel\ModelApiFactory;

/** The Claude models of Anthropic through the Messages API (`languageModel.model` claude://<model>, F-21). */
final class ClaudeApiFactory implements ModelApiFactory
{
    private const SETTINGS = ['apiKey'];

    public function describe(): ModelApiDescription
    {
        return new ModelApiDescription('claude', 'Anthropic Messages API');
    }

    public function create(ModelApiEnvironment $environment): ModelApi
    {
        $unknown = array_diff(array_keys($environment->settings->entries()), self::SETTINGS);
        if ($unknown !== []) {
            throw new \InvalidArgumentException(sprintf('%s: unknown (known: %s)', implode(', ', $unknown), implode(', ', self::SETTINGS)));
        }
        $key = $environment->settings->get('apiKey')->string() ?? '';
        if (trim($key) === '') {
            throw new \InvalidArgumentException('apiKey: the API key of the Anthropic Console is required');
        }

        return new ClaudeApi(trim($key), $environment->model);
    }
}
