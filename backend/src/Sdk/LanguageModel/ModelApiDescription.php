<?php

declare(strict_types=1);

namespace CommonSight\Sdk\LanguageModel;

/** Who a language model API is: its id, the scheme of `languageModel.model` (e.g. claude), and its name. */
final readonly class ModelApiDescription
{
    public function __construct(public string $id, public string $name)
    {
        if (preg_match('/^[a-z][a-z0-9-]{0,30}$/', $id) !== 1) {
            throw new \InvalidArgumentException('Invalid API id: ' . $id);
        }
    }
}
