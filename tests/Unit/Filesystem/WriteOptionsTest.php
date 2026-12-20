<?php

declare(strict_types=1);

namespace Tests\Unit\Filesystem;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Filesystem\WriteOptions;

final class WriteOptionsTest extends TestCase
{
    public function test_both_values_are_optional(): void
    {
        $options = new WriteOptions();

        self::assertNull($options->contentType);
        self::assertNull($options->cacheControl);
    }

    public function test_valid_values_are_kept_as_given(): void
    {
        $options = new WriteOptions('text/html; charset=utf-8', "public,\tmax-age=60");

        self::assertSame('text/html; charset=utf-8', $options->contentType);
        self::assertSame("public,\tmax-age=60", $options->cacheControl);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidValues(): iterable
    {
        yield 'carriage return' => ["image/png\rX-Injected: 1"];
        yield 'line feed' => ["image/png\nX-Injected: 1"];
        yield 'NUL' => ["image/png\0"];
        yield 'other control' => ["image/\x01png"];
        yield 'DEL' => ["image/png\x7F"];
        yield 'empty' => [''];
        yield 'blank' => ['   '];
    }

    #[DataProvider('invalidValues')]
    public function test_an_invalid_content_type_is_rejected(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The content type must be a non-empty value without control characters.');

        new WriteOptions($value);
    }

    #[DataProvider('invalidValues')]
    public function test_an_invalid_cache_control_is_rejected(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The cache control must be a non-empty value without control characters.');

        new WriteOptions(null, $value);
    }
}
