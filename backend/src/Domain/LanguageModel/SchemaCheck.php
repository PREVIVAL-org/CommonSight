<?php

declare(strict_types=1);

namespace CommonSight\Domain\LanguageModel;

/**
 * Checks decoded JSON against the part of JSON Schema that questions to a language model use (F-21.AC04): type,
 * properties, required, additionalProperties false, items, enum, minItems, maxItems. Other keywords are not checked.
 */
final class SchemaCheck
{
    /** @param array<mixed> $schema */
    public function matches(mixed $data, array $schema): bool
    {
        if (is_array($schema['enum'] ?? null) && !in_array($data, $schema['enum'], true)) {
            return false;
        }

        return match ($schema['type'] ?? null) {
            'object' => is_array($data) && ($data === [] || !array_is_list($data)) && $this->object($data, $schema),
            'array' => is_array($data) && array_is_list($data) && $this->list($data, $schema),
            'string' => is_string($data),
            'integer' => is_int($data),
            'number' => is_int($data) || is_float($data),
            'boolean' => is_bool($data),
            'null' => $data === null,
            default => true,
        };
    }

    /**
     * @param array<mixed> $data
     * @param array<mixed> $schema
     */
    private function object(array $data, array $schema): bool
    {
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        $required = is_array($schema['required'] ?? null) ? $schema['required'] : [];
        if (array_diff(array_filter($required, 'is_string'), array_map('strval', array_keys($data))) !== []) {
            return false;
        }
        $closed = ($schema['additionalProperties'] ?? true) === false;
        foreach ($data as $name => $value) {
            $property = $properties[$name] ?? null;
            if (is_array($property) ? !$this->matches($value, $property) : $closed) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<mixed> $data
     * @param array<mixed> $schema
     */
    private function list(array $data, array $schema): bool
    {
        $min = is_int($schema['minItems'] ?? null) ? $schema['minItems'] : 0;
        $max = is_int($schema['maxItems'] ?? null) ? $schema['maxItems'] : PHP_INT_MAX;
        if (count($data) < $min || count($data) > $max) {
            return false;
        }
        $items = $schema['items'] ?? null;
        if (!is_array($items)) {
            return true;
        }
        foreach ($data as $value) {
            if (!$this->matches($value, $items)) {
                return false;
            }
        }

        return true;
    }
}
