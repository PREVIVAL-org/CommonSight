<?php

declare(strict_types=1);

namespace CommonSight\Sdk\LanguageModel;

use CommonSight\Model\LanguageModel\ModelAnswer;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Port\LanguageModel;

/** No language model configured: every question is answered with "not available", without any request. */
final class NoLanguageModel implements LanguageModel
{
    public function configured(): bool
    {
        return false;
    }

    public function ask(ModelQuestion $question): ModelAnswer
    {
        return ModelAnswer::unavailable('no language model configured');
    }
}
