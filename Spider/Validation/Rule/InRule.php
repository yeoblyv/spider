<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

final class InRule implements RuleInterface
{
    /** @param list<string> $allowed */
    public function __construct(private readonly array $allowed)
    {
    }

    public function passes(mixed $value): bool
    {
        return is_scalar($value) && in_array((string)$value, $this->allowed, true);
    }

    public function message(string $field): string
    {
        $list = implode(', ', $this->allowed);
        return "The {$field} field must be one of: {$list}.";
    }
}
