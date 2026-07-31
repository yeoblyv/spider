<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Password;

use PHPUnit\Framework\TestCase;
use Spider\Security\Password\Argon2PasswordHasher;

final class Argon2PasswordHasherTest extends TestCase
{
    private const FAST_OPTIONS = ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1];

    /** @param array{memory_cost?: int, time_cost?: int, threads?: int} $options */
    private function hasher(string $pepper = 'test-pepper', array $options = self::FAST_OPTIONS): Argon2PasswordHasher
    {
        return new Argon2PasswordHasher($pepper, $options);
    }

    public function test_a_hashed_password_verifies_against_its_plaintext(): void
    {
        $hasher = $this->hasher();

        $hash = $hasher->hash('correct horse battery staple');

        self::assertTrue($hasher->verify('correct horse battery staple', $hash));
    }

    public function test_verification_fails_for_the_wrong_password(): void
    {
        $hasher = $this->hasher();
        $hash = $hasher->hash('correct horse battery staple');

        self::assertFalse($hasher->verify('wrong password', $hash));
    }

    public function test_the_hash_is_an_argon2id_hash(): void
    {
        $hasher = $this->hasher();

        $hash = $hasher->hash('correct horse battery staple');

        self::assertStringStartsWith('$argon2id$', $hash);
    }

    public function test_hashing_the_same_password_twice_produces_different_hashes(): void
    {
        $hasher = $this->hasher();

        self::assertNotSame($hasher->hash('same password'), $hasher->hash('same password'));
    }

    public function test_a_different_pepper_fails_to_verify_a_hash_from_another_pepper(): void
    {
        $hashedWithPepperA = $this->hasher('pepper-a')->hash('correct horse battery staple');

        self::assertFalse($this->hasher('pepper-b')->verify('correct horse battery staple', $hashedWithPepperA));
    }

    public function test_it_rejects_an_empty_pepper(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Argon2PasswordHasher('');
    }

    public function test_needs_rehash_is_false_for_a_hash_matching_current_cost_options(): void
    {
        $hasher = $this->hasher();
        $hash = $hasher->hash('correct horse battery staple');

        self::assertFalse($hasher->needsRehash($hash));
    }

    public function test_needs_rehash_is_true_when_cost_options_have_increased(): void
    {
        $old = $this->hasher(options: self::FAST_OPTIONS);
        $hash = $old->hash('correct horse battery staple');

        $upgraded = $this->hasher(options: ['memory_cost' => 2048, 'time_cost' => 2, 'threads' => 1]);

        self::assertTrue($upgraded->needsRehash($hash));
    }
}
