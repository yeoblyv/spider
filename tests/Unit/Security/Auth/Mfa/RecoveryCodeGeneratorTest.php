<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth\Mfa;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\Mfa\RecoveryCodeGenerator;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;

final class RecoveryCodeGeneratorTest extends TestCase
{
    private function generator(): RecoveryCodeGenerator
    {
        return new RecoveryCodeGenerator(new Crypto(new KeyRing([1 => str_repeat('a', 32)], 1)));
    }

    public function test_it_generates_the_requested_number_of_codes(): void
    {
        $codes = $this->generator()->generate(5);

        self::assertCount(5, $codes);
    }

    public function test_every_generated_code_is_unique(): void
    {
        $codes = $this->generator()->generate(20);

        $plaintexts = array_map(static fn ($c) => $c->plaintext, $codes);

        self::assertCount(20, array_unique($plaintexts));
    }

    public function test_the_hash_is_never_the_plaintext(): void
    {
        foreach ($this->generator()->generate(3) as $code) {
            self::assertNotSame($code->plaintext, $code->hash);
        }
    }

    public function test_verify_finds_the_matching_hash_and_returns_its_index(): void
    {
        $generator = $this->generator();
        $codes = $generator->generate(3);
        $hashes = array_map(static fn ($c) => $c->hash, $codes);

        self::assertSame(1, $generator->verify($codes[1]->plaintext, $hashes));
    }

    public function test_verify_returns_null_for_a_code_that_matches_nothing(): void
    {
        $generator = $this->generator();
        $hashes = array_map(static fn ($c) => $c->hash, $generator->generate(3));

        self::assertNull($generator->verify('NOT-A-REAL-CODE', $hashes));
    }

    public function test_a_code_generated_by_a_differently_keyed_generator_does_not_verify(): void
    {
        $generator = $this->generator();
        $codes = $generator->generate(1);

        $otherGenerator = new RecoveryCodeGenerator(new Crypto(new KeyRing([1 => str_repeat('b', 32)], 1)));

        self::assertNull($otherGenerator->verify($codes[0]->plaintext, [$codes[0]->hash]));
    }

    public function test_a_code_generated_before_a_key_rotation_still_verifies(): void
    {
        $codes = $this->generator()->generate(2);
        $hashes = array_map(static fn ($code): string => $code->hash, $codes);
        $rotated = new RecoveryCodeGenerator(new Crypto(new KeyRing([1 => str_repeat('a', 32), 2 => str_repeat('b', 32)], 2)));

        self::assertSame(1, $rotated->verify($codes[1]->plaintext, $hashes));
    }
}
