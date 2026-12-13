<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\LanguageModel\LanguageModelState;
use CommonSight\Port\LanguageModelStateStore;

/** What the core keeps about the language model, in memory. */
final class InMemoryLanguageModelState implements LanguageModelStateStore
{
    public LanguageModelState $state;
    /** Set: every write fails with this message, like a file without write permission. */
    public ?string $writeFails = null;

    public function __construct()
    {
        $this->state = new LanguageModelState();
    }

    public function read(): LanguageModelState
    {
        return $this->state;
    }

    public function write(LanguageModelState $state): void
    {
        if ($this->writeFails !== null) {
            throw new \RuntimeException($this->writeFails);
        }
        $this->state = $state;
    }
}
