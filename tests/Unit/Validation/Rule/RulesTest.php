<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Rule;

use PHPUnit\Framework\TestCase;
use Spider\Validation\Rule\ArrayRule;
use Spider\Validation\Rule\BooleanRule;
use Spider\Validation\Rule\EmailRule;
use Spider\Validation\Rule\InRule;
use Spider\Validation\Rule\IntegerRule;
use Spider\Validation\Rule\MaxRule;
use Spider\Validation\Rule\MinRule;
use Spider\Validation\Rule\NumericRule;
use Spider\Validation\Rule\RegexRule;
use Spider\Validation\Rule\StringRule;

final class RulesTest extends TestCase
{
    public function test_string_rule(): void
    {
        $rule = new StringRule();
        self::assertTrue($rule->passes('hello'));
        self::assertFalse($rule->passes(42));
        self::assertNotEmpty($rule->message('name'));
    }

    public function test_integer_rule(): void
    {
        $rule = new IntegerRule();
        self::assertTrue($rule->passes(42));
        self::assertTrue($rule->passes('42'));
        self::assertFalse($rule->passes('42.5'));
        self::assertFalse($rule->passes('abc'));
    }

    public function test_numeric_rule(): void
    {
        $rule = new NumericRule();
        self::assertTrue($rule->passes(42));
        self::assertTrue($rule->passes(42.5));
        self::assertTrue($rule->passes('42.5'));
        self::assertFalse($rule->passes('abc'));
    }

    public function test_boolean_rule(): void
    {
        $rule = new BooleanRule();
        self::assertTrue($rule->passes(true));
        self::assertTrue($rule->passes('true'));
        self::assertTrue($rule->passes(0));
        self::assertFalse($rule->passes('yes'));
    }

    public function test_array_rule(): void
    {
        $rule = new ArrayRule();
        self::assertTrue($rule->passes([1, 2]));
        self::assertFalse($rule->passes('not-an-array'));
    }

    public function test_email_rule(): void
    {
        $rule = new EmailRule();
        self::assertTrue($rule->passes('user@example.com'));
        self::assertFalse($rule->passes('not-an-email'));
    }

    public function test_min_rule_on_a_string_checks_length(): void
    {
        $rule = new MinRule(3);
        self::assertTrue($rule->passes('abc'));
        self::assertFalse($rule->passes('ab'));
    }

    public function test_min_rule_on_a_number_checks_value(): void
    {
        $rule = new MinRule(10);
        self::assertTrue($rule->passes(10));
        self::assertFalse($rule->passes(9));
    }

    public function test_min_rule_on_an_array_checks_count(): void
    {
        $rule = new MinRule(2);
        self::assertTrue($rule->passes([1, 2]));
        self::assertFalse($rule->passes([1]));
    }

    public function test_max_rule_on_a_string_checks_length(): void
    {
        $rule = new MaxRule(3);
        self::assertTrue($rule->passes('abc'));
        self::assertFalse($rule->passes('abcd'));
    }

    public function test_in_rule(): void
    {
        $rule = new InRule(['draft', 'published']);
        self::assertTrue($rule->passes('draft'));
        self::assertFalse($rule->passes('archived'));
    }

    public function test_regex_rule(): void
    {
        $rule = new RegexRule('/^[a-z]+$/');
        self::assertTrue($rule->passes('abc'));
        self::assertFalse($rule->passes('ABC'));
        self::assertFalse($rule->passes('123'));
    }

    public function test_min_and_max_in_numeric_mode_compare_numeric_strings_by_value(): void
    {
        self::assertFalse((new MaxRule(120, true))->passes('1000'));
        self::assertTrue((new MaxRule(120, true))->passes(' 120 '));
        self::assertTrue((new MinRule(10, true))->passes('15'));
        self::assertFalse((new MinRule(1, true))->passes('-5'));
    }

    public function test_min_and_max_in_numeric_mode_leave_non_numeric_values_to_the_type_rule(): void
    {
        self::assertTrue((new MaxRule(1, true))->passes('not a number'));
        self::assertTrue((new MinRule(100, true))->passes('abc'));
    }

    public function test_min_and_max_without_numeric_mode_compare_string_length(): void
    {
        self::assertTrue((new MaxRule(4))->passes('1000'));
        self::assertFalse((new MinRule(10))->passes('15'));
    }
}
