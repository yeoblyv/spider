<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

/**
 * Maximum string length, array count, or numeric value, depending on $value's type.
 *
 * On a field declared integer or numeric (numeric mode), a numeric string is
 * compared by its value, so form and query input such as '1000' is bounded
 * like the number 1000. A non-numeric value passes in numeric mode, because
 * the type rule already reports it.
 *
 * @since 1.0.0
 */
final class MaxRule implements RuleInterface
{
    /**
     * @param float $max     The bound.
     * @param bool  $numeric Compare numeric strings by value (the field is integer or numeric).
     */
    public function __construct(private readonly float $max, private readonly bool $numeric = false)
    {
    }

    public function passes(mixed $value): bool
    {
        if ($this->numeric) {
            $number = self::number($value);

            return $number === null || $number <= $this->max;
        }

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

    private static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        if (is_string($value) && is_numeric(trim($value))) {
            return (float)trim($value);
        }

        return null;
    }
}
