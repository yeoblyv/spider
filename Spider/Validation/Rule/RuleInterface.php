<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

interface RuleInterface
{
    public function passes(mixed $value): bool;

    public function message(string $field): string;
}
