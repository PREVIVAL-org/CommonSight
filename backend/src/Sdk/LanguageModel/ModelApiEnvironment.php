<?php

declare(strict_types=1);

namespace CommonSight\Sdk\LanguageModel;

use CommonSight\Model\Decoded;

/** What the core lends an API: the model of `languageModel.model` and the settings (`languageModel.settings`), validated by the API. */
final readonly class ModelApiEnvironment
{
    public function __construct(public Decoded $settings, public string $model) {}
}
