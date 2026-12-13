<?php

declare(strict_types=1);

namespace CommonSight\Model\LanguageModel;

/** The answer of the language model as data of the asked form, or "not available" with its cause (F-21). */
final readonly class ModelAnswer
{
    /** @param array<mixed>|null $data */
    private function __construct(public ?array $data, public ?string $cause) {}

    /** @param array<mixed> $data */
    public static function answered(array $data): self
    {
        return new self($data, null);
    }

    /** Not available: no model configured, a failure of any kind, or the limit of the day reached. */
    public static function unavailable(string $cause): self
    {
        return new self(null, $cause);
    }

    /** @phpstan-assert-if-true !null $this->data */
    public function available(): bool
    {
        return $this->data !== null;
    }
}
