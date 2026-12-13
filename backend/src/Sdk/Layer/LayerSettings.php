<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Layer;

/** The validated settings of one layer, by name. */
final readonly class LayerSettings
{
    /** @param array<string, float|string> $values */
    public function __construct(private array $values = []) {}

    /** @throws \OutOfBoundsException for a setting the layer did not declare as a number */
    public function float(string $name): float
    {
        $value = $this->values[$name] ?? null;

        return is_float($value) ? $value : throw new \OutOfBoundsException('Number setting not declared: ' . $name);
    }

    /** @throws \OutOfBoundsException for a setting the layer did not declare as a choice */
    public function choice(string $name): string
    {
        $value = $this->values[$name] ?? null;

        return is_string($value) ? $value : throw new \OutOfBoundsException('Choice setting not declared: ' . $name);
    }
}
