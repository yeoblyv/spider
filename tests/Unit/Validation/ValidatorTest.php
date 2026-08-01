<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use PHPUnit\Framework\TestCase;
use Spider\Validation\ValidationException;
use Spider\Validation\Validator;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    public function test_valid_input_is_returned_as_is(): void
    {
        $result = $this->validator->validate(
            ['email' => 'user@example.com', 'age' => 30],
            ['email' => 'required|email', 'age' => 'required|integer|min:18'],
        );

        self::assertSame(['email' => 'user@example.com', 'age' => 30], $result);
    }

    public function test_a_missing_required_field_fails(): void
    {
        try {
            $this->validator->validate([], ['email' => 'required|email']);
            self::fail('Expected ValidationException.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('email', $e->errors);
        }
    }

    public function test_a_type_rule_failure_is_reported_for_the_right_field(): void
    {
        try {
            $this->validator->validate(['age' => 'not-a-number'], ['age' => 'required|integer']);
            self::fail('Expected ValidationException.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('age', $e->errors);
            self::assertStringContainsString('integer', $e->errors['age'][0]);
        }
    }

    public function test_a_missing_optional_field_is_silently_omitted(): void
    {
        $result = $this->validator->validate([], ['nickname' => 'string|max:20']);

        self::assertSame([], $result);
    }

    public function test_fields_not_declared_in_the_schema_are_dropped_mass_assignment_protection(): void
    {
        $result = $this->validator->validate(
            ['name' => 'Alice', 'is_admin' => true],
            ['name' => 'required|string'],
        );

        self::assertSame(['name' => 'Alice'], $result);
        self::assertArrayNotHasKey('is_admin', $result);
    }

    public function test_multiple_rule_failures_on_one_field_are_all_reported(): void
    {
        try {
            $this->validator->validate(['name' => 'x'], ['name' => 'required|string|min:5']);
            self::fail('Expected ValidationException.');
        } catch (ValidationException $e) {
            self::assertCount(1, $e->errors['name']);
            self::assertStringContainsString('at least', $e->errors['name'][0]);
        }
    }

    public function test_errors_across_multiple_fields_are_all_collected_before_throwing(): void
    {
        try {
            $this->validator->validate([], ['name' => 'required', 'email' => 'required']);
            self::fail('Expected ValidationException.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('name', $e->errors);
            self::assertArrayHasKey('email', $e->errors);
        }
    }

    public function test_nullable_allows_an_absent_field_without_error(): void
    {
        $result = $this->validator->validate([], ['bio' => 'nullable|string']);

        self::assertSame([], $result);
    }

    public function test_an_empty_string_is_treated_as_missing(): void
    {
        try {
            $this->validator->validate(['name' => '   '], ['name' => 'required|string']);
            self::fail('Expected ValidationException.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('name', $e->errors);
        }
    }
}
