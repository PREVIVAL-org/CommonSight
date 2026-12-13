<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Layer;

/**
 * A setting a layer reads from config.php (layers.<id>.settings, L-D5): a number with default and range, or one of
 * fixed words (choice()). The core validates the value; checks across settings (e.g. high above warning) are the layer's.
 */
final readonly class LayerSetting
{
    /** @param list<string> $choices the allowed words of a choice; empty for a number */
    public function __construct(
        public string $name,
        public float|string $default,
        public ?float $min = null,
        public ?float $max = null,
        public string $description = '',
        public array $choices = [],
    ) {
        if (preg_match('/^[a-z][A-Za-z0-9]{0,40}$/', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid setting name: ' . $name);
        }
        if (is_string($default) === ($choices === [])) {
            throw new \InvalidArgumentException($name . ': a setting is a number, or one of its choices with one of them as default');
        }
        // The default is used when nobody configures the setting, so it must pass its own check.
        $this->accept($default);
    }

    /** @param non-empty-list<string> $choices */
    public static function choice(string $name, array $choices, string $default, string $description = ''): self
    {
        return new self($name, $default, null, null, $description, $choices);
    }

    /** @throws \InvalidArgumentException if the value is not a number in range, or not one of the choices */
    public function accept(mixed $value): float|string
    {
        if ($this->choices !== []) {
            if (!is_string($value) || !in_array($value, $this->choices, true)) {
                throw new \InvalidArgumentException(sprintf('%s must be one of %s', $this->name, implode(', ', $this->choices)));
            }

            return $value;
        }
        if (!is_int($value) && !is_float($value)) {
            throw new \InvalidArgumentException($this->name . ' must be a number');
        }
        $number = (float) $value;
        if (!is_finite($number)) {
            throw new \InvalidArgumentException($this->name . ' must be a finite number');
        }
        if (($this->min !== null && $number < $this->min) || ($this->max !== null && $number > $this->max)) {
            throw new \InvalidArgumentException(sprintf('%s must be between %s and %s', $this->name, $this->min ?? '-∞', $this->max ?? '∞'));
        }

        return $number;
    }
}
