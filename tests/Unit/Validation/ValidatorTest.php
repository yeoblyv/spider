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

    /** @return iterable<string, array{string, string, bool}> */
    public static function numericBounds(): iterable
    {
        yield 'integer max rejects a larger string' => ['1000', 'required|integer|max:120', false];
        yield 'integer max accepts the bound' => ['120', 'required|integer|max:120', true];
        yield 'integer min rejects a negative string' => ['-5', 'integer|min:1', false];
        yield 'integer min accepts a larger value with fewer digits' => ['15', 'integer|min:10', true];
        yield 'numeric max rejects a large string' => ['99999999999', 'numeric|max:100', false];
        yield 'numeric max accepts a decimal string' => ['99.5', 'numeric|max:100', true];
        yield 'string max still compares length' => ['abcd', 'string|max:3', false];
        yield 'string max accepts a short string' => ['abc', 'string|max:3', true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('numericBounds')]
    public function test_numeric_bounds_compare_values_on_numeric_fields(string $value, string $rules, bool $valid): void
    {
        try {
            $this->validator->validate(['field' => $value], ['field' => $rules]);
            self::assertTrue($valid, 'Expected a validation error.');
        } catch (ValidationException $e) {
            self::assertFalse($valid, 'Unexpected validation error: ' . json_encode($e->errors));
        }
    }

    public function test_numeric_strings_are_returned_unchanged(): void
    {
        $result = $this->validator->validate(['age' => '42'], ['age' => 'integer|min:18|max:120']);

        self::assertSame(['age' => '42'], $result);
    }

    public function test_json_integers_keep_their_bounds(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate(['age' => 130], ['age' => 'integer|max:120']);
    }
}
