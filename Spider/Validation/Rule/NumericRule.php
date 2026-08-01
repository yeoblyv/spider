<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

final class NumericRule implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
    }

    public function message(string $field): string
    {
        return "The {$field} field must be numeric.";
    }
}
