<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Rule;

use PHPUnit\Framework\TestCase;
use Spider\Validation\Rule\InRule;
use Spider\Validation\Rule\MinRule;
use Spider\Validation\Rule\RegexRule;
use Spider\Validation\Rule\RuleFactory;
use Spider\Validation\Rule\StringRule;

final class RuleFactoryTest extends TestCase
{
    public function test_a_bare_rule_name_is_constructed_with_no_parameters(): void
    {
        self::assertInstanceOf(StringRule::class, RuleFactory::make('string'));
    }

    public function test_a_parameterized_rule_receives_its_argument(): void
    {
        $rule = RuleFactory::make('min:3');

        self::assertInstanceOf(MinRule::class, $rule);
        self::assertTrue($rule->passes('abc'));
        self::assertFalse($rule->passes('ab'));
    }

    public function test_a_comma_separated_parameter_list_is_split(): void
    {
        $rule = RuleFactory::make('in:draft,published,archived');

        self::assertInstanceOf(InRule::class, $rule);
        self::assertTrue($rule->passes('archived'));
    }

    public function test_a_regex_pattern_is_not_split_on_its_own_commas(): void
    {
        $rule = RuleFactory::make('regex:/^[a-z,]+$/');

        self::assertInstanceOf(RegexRule::class, $rule);
        self::assertTrue($rule->passes('a,b,c'));
    }

    public function test_an_unknown_rule_name_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        RuleFactory::make('not-a-real-rule');
    }

    public function test_numeric_context_switches_min_and_max_to_value_comparison(): void
    {
        self::assertFalse(RuleFactory::make('max:120', true)->passes('1000'));
        self::assertTrue(RuleFactory::make('max:120')->passes('1000'));
    }
}
