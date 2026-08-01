<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

/** Maximum string length, array count, or numeric value, depending on $value's type. */
final class MaxRule implements RuleInterface
{
    public function __construct(private readonly float $max)
    {
    }

    public function passes(mixed $value): bool
    {
        return self::size($value) <= $this->max;
    }

    public function message(string $field): string
    {
        return "The {$field} field must not be greater than {$this->max}.";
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
