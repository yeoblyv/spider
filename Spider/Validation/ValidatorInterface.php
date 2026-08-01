<?php

declare(strict_types=1);

namespace Spider\Validation;

/** Declarative schema validation (docs/security-and-api-spec.md §I.5, §I.10). */
interface ValidatorInterface
{
    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $schema Field => pipe-delimited rules, e.g. "required|string|max:255".
     * @return array<string, mixed> Only the fields declared in $schema — anything else in $input is
     *                               dropped, which is also this framework's mass-assignment protection.
     * @throws ValidationException When any field fails its rules.
     */
    public function validate(array $input, array $schema): array;
}
