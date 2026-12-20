<?php

declare(strict_types=1);

namespace Spider\Validation;

use Spider\Validation\Rule\RuleFactory;

/**
 * Rule tokens are pipe-delimited (e.g. "required|string|max:255"). "required"
 * and "nullable" are control-flow, not delegated to a Rule: a missing or
 * empty value fails immediately under "required" and every other rule for
 * that field is skipped (checking a type/format rule against absent data is
 * meaningless); without "required" a missing value is simply omitted from
 * the result, valid or not.
 */
final class Validator implements ValidatorInterface
{
    public function validate(array $input, array $schema): array
    {
        $validated = [];
        $errors = [];

        foreach ($schema as $field => $ruleString) {
            $rules = array_values(array_filter(array_map('trim', explode('|', $ruleString)), static fn (string $r): bool => $r !== ''));
            $isRequired = in_array('required', $rules, true);
            $ruleNames = array_map(static fn (string $r): string => explode(':', $r, 2)[0], $rules);
            $isNumeric = array_intersect($ruleNames, ['int', 'integer', 'numeric']) !== [];

            $value = array_key_exists($field, $input) ? $input[$field] : null;
            $isMissing = $value === null || (is_string($value) && trim($value) === '');

            if ($isMissing) {
                if ($isRequired) {
                    $errors[$field][] = "The {$field} field is required.";
                }
                continue;
            }

            foreach ($rules as $ruleName) {
                if ($ruleName === 'required' || $ruleName === 'nullable') {
                    continue;
                }

                $rule = RuleFactory::make($ruleName, $isNumeric);
                if (!$rule->passes($value)) {
                    $errors[$field][] = $rule->message($field);
                }
            }

            $validated[$field] = $value;
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $validated;
    }
}
