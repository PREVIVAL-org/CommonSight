<?php

declare(strict_types=1);

namespace CommonSight\Model\LanguageModel;

/** A question to the language model (F-21): what to do, the texts to do it with, and the form of the answer. */
final readonly class ModelQuestion
{
    /** @param array<string, mixed> $schema JSON schema of the answer, an object */
    public function __construct(
        public string $instruction,
        public string $input,
        public array $schema,
        /** upper bound of the answer; the API cuts it off beyond */
        public int $maxAnswerTokens = 4096,
    ) {
        if ($instruction === '' || ($schema['type'] ?? null) !== 'object') {
            throw new \InvalidArgumentException('A question needs an instruction and an object schema');
        }
    }
}
