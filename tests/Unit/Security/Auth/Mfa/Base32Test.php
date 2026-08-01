<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth\Mfa;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\Mfa\Base32;

final class Base32Test extends TestCase
{
    /**
     * RFC 4648 §10 test vectors.
     *
     * @return iterable<array{0: string, 1: string}>
     */
    public static function rfc4648Vectors(): iterable
    {
        yield ['', ''];
        yield ['f', 'MY======'];
        yield ['fo', 'MZXQ===='];
        yield ['foo', 'MZXW6==='];
        yield ['foob', 'MZXW6YQ='];
        yield ['fooba', 'MZXW6YTB'];
        yield ['foobar', 'MZXW6YTBOI======'];
    }

    /** @dataProvider rfc4648Vectors */
    public function test_it_encodes_per_rfc4648(string $input, string $expected): void
    {
        self::assertSame(rtrim($expected, '='), Base32::encode($input));
    }

    /** @dataProvider rfc4648Vectors */
    public function test_it_decodes_per_rfc4648(string $expectedPlain, string $encoded): void
    {
        self::assertSame($expectedPlain, Base32::decode($encoded));
    }

    public function test_decode_accepts_lowercase_input(): void
    {
        self::assertSame('foobar', Base32::decode(strtolower('MZXW6YTBOI')));
    }

    public function test_arbitrary_bytes_round_trip(): void
    {
        $bytes = random_bytes(20);

        self::assertSame($bytes, Base32::decode(Base32::encode($bytes)));
    }

    public function test_decode_rejects_an_invalid_character(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Base32::decode('01189998819991197253');
    }
}
