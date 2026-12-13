<?php

declare(strict_types=1);

namespace CommonSight\Port;

use CommonSight\Model\LanguageModel\LanguageModelState;

/** Reads and writes what the core keeps about the language model (requests of the day, success, failures). */
interface LanguageModelStateStore
{
    /** An empty state if nothing was kept yet. */
    public function read(): LanguageModelState;

    public function write(LanguageModelState $state): void;
}
