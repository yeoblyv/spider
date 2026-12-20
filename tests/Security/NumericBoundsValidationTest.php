<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Validation\ValidationException;
use Spider\Validation\Validator;

/**
 * Form and query input arrives as strings. Numeric bounds on integer and
 * numeric fields must still compare the value, or a negative quantity or an
 * oversized page size passes validation.
 */
final class NumericBoundsValidationTest extends TestCase
{
    /** @return iterable<string, array{array<string, string>, array<string, string>}> */
    public static function outOfBoundsQueryInput(): iterable
    {
        yield 'negative quantity' => [['quantity' => '-5'], ['quantity' => 'required|integer|min:1']];
        yield 'oversized page size' => [['per_page' => '1000000'], ['per_page' => 'integer|min:1|max:100']];
        yield 'oversized amount' => [['amount' => '99999999999'], ['amount' => 'numeric|max:100']];
    }

    /**
     * @param array<string, string> $input
     * @param array<string, string> $schema
     */
    #[DataProvider('outOfBoundsQueryInput')]
    public function test_out_of_bounds_string_input_is_rejected(array $input, array $schema): void
    {
        $this->expectException(ValidationException::class);

        (new Validator())->validate($input, $schema);
    }
}
