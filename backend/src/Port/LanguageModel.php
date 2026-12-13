<?php

declare(strict_types=1);

namespace CommonSight\Port;

use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;

/**
 * The external language model the core lends plugins (F-21). The plugin does not know which API answers; any failure
 * comes back as "not available", never as an exception.
 */
interface LanguageModel
{
    /** Whether a model is configured at all; without one a plugin works as it did before. */
    public function configured(): bool;

    public function ask(ModelQuestion $question): ModelAnswer;
}
