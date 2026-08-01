<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Password\Argon2PasswordHasher;

/**
 * Baseline OWASP ASVS v4.0.3 checks for the framework's cryptographic and
 * password-hashing primitives (docs/security-and-api-spec.md §II.9).
 */
final class AsvsSecurityTestSuiteTest extends TestCase
{
    /** ASVS 2.4.1, 2.4.5: passwords are hashed with Argon2id, and hash/verify round-trip correctly. */
    public function test_password_hashing_uses_argon2id(): void
    {
        $hasher = new Argon2PasswordHasher('a-test-pepper-not-used-in-production');

        $password = 'correct horse battery staple';
        $hash = $hasher->hash($password);

        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertTrue($hasher->verify($password, $hash));
        self::assertFalse($hasher->verify('wrong', $hash));
    }

    /** ASVS 6.2.1: data at rest is encrypted with a strong, authenticated algorithm, not stored in plaintext. */
    public function test_encryption_at_rest_round_trips_and_hides_the_plaintext(): void
    {
        $crypto = new Crypto(new KeyRing([1 => random_bytes(32)], 1));

        $plaintext = 'Confidential PII data';
        $encrypted = $crypto->encrypt($plaintext);

        self::assertNotSame($plaintext, $encrypted);
        self::assertSame($plaintext, $crypto->decrypt($encrypted));
    }
}
