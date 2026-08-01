<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

final class EmailRule implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function message(string $field): string
    {
        return "The {$field} field must be a valid email address.";
    }
}
