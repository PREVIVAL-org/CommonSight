<?php

declare(strict_types=1);

namespace CommonSight\Infrastructure\Storage;

use CommonSight\Model\Decoded;
use CommonSight\Model\LanguageModel\LanguageModelState;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\LanguageModelStateStore;

/** What the core keeps about the language model, in state/language-model.json; missing or unreadable counts as empty. */
final class LanguageModelStateFile implements LanguageModelStateStore
{
    public function __construct(private readonly string $stateDir, private readonly AtomicFile $files) {}

    public function read(): LanguageModelState
    {
        $contents = $this->files->read($this->stateDir . '/language-model.json');
        if ($contents === null) {
            return new LanguageModelState();
        }
        try {
            $data = Decoded::of(json_decode($contents, true, 4, JSON_THROW_ON_ERROR));
            $lastSuccess = $data->get('lastSuccessAt')->string();

            return new LanguageModelState(
                $data->get('day')->string(),
                $data->get('requests')->int() ?? 0,
                $lastSuccess === null ? null : UtcInstant::fromIso($lastSuccess),
                $data->get('consecutiveFailures')->int() ?? 0,
                $data->get('lastFailure')->string(),
            );
        } catch (\JsonException|\InvalidArgumentException) {
            return new LanguageModelState();
        }
    }

    public function write(LanguageModelState $state): void
    {
        $this->files->write($this->stateDir . '/language-model.json', json_encode($state, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    }
}
