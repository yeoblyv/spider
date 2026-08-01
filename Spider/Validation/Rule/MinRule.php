<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

/** Minimum string length, array count, or numeric value, depending on $value's type. */
final class MinRule implements RuleInterface
{
    public function __construct(private readonly float $min)
    {
    }

    public function passes(mixed $value): bool
    {
        return self::size($value) >= $this->min;
    }

    public function message(string $field): string
    {
        return "The {$field} field must be at least {$this->min}.";
    }

    private static function size(mixed $value): float
    {
        return match (true) {
            is_string($value) => (float)mb_strlen($value),
            is_array($value) => (float)count($value),
            is_int($value), is_float($value) => (float)$value,
            default => 0.0,
        };
    }
}
