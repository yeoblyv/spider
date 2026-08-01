<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

final class BooleanRule implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        return is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false'], true);
    }

    public function message(string $field): string
    {
        return "The {$field} field must be true or false.";
    }
}
