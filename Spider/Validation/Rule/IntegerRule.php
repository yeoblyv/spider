<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

final class IntegerRule implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        if (is_int($value)) {
            return true;
        }

        return is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    public function message(string $field): string
    {
        return "The {$field} field must be an integer.";
    }
}
