<?php

declare(strict_types=1);

namespace Spider\Validation\Rule;

/** Parses one rule token (e.g. "min:3", "in:draft,published") from a schema's pipe-delimited rule string into a {@see RuleInterface}. */
final class RuleFactory
{
    /**
     * @param string $ruleSpec       One rule token, such as "max:120".
     * @param bool   $numericContext The field is declared integer or numeric, so min and max compare values.
     *
     * @throws \InvalidArgumentException When the rule name is unknown.
     */
    public static function make(string $ruleSpec, bool $numericContext = false): RuleInterface
    {
        $name = $ruleSpec;
        $paramString = null;
        $colon = strpos($ruleSpec, ':');
        if ($colon !== false) {
            $name = substr($ruleSpec, 0, $colon);
            $paramString = substr($ruleSpec, $colon + 1);
        }
        $params = $paramString !== null ? explode(',', $paramString) : [];

        return match ($name) {
            'string' => new StringRule(),
            'int', 'integer' => new IntegerRule(),
            'numeric' => new NumericRule(),
            'bool', 'boolean' => new BooleanRule(),
            'array' => new ArrayRule(),
            'email' => new EmailRule(),
            'min' => new MinRule((float)($params[0] ?? 0), $numericContext),
            'max' => new MaxRule((float)($params[0] ?? 0), $numericContext),
            'in' => new InRule($params),
            'regex' => new RegexRule($paramString ?? ''),
            default => throw new \InvalidArgumentException("Unknown validation rule: \"{$name}\"."),
        };
    }
}
