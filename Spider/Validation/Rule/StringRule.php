<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

final class StringRule implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        return is_string($value);
    }

    public function message(string $field): string
    {
        return "The {$field} field must be a string.";
    }
}
