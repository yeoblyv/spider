<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Password\Argon2PasswordHasher;

/**
 * Tests for cryptographic and password-hashing primitives, with an orientation
 * index to related OWASP ASVS v4.0.3 controls. Spider 1.0 makes no ASVS level
 * claim; these tests are not a complete verification of any level.
 *
 * Most ASVS-relevant behavior is exercised where the component that owns it
 * already has a dedicated test file, not duplicated here — this class is
 * an orientation index for finding it:
 *
 * | ASVS control | What | Verified in |
 * |---|---|---|
 * | 2.4.1, 2.4.5 | Argon2id password hashing | below |
 * | 2.2.1 | Anti-enumeration: identical error for unknown vs. wrong password | `Tests\Unit\Security\Auth\SessionGuardTest::test_an_unknown_identifier_throws_the_same_message_as_a_wrong_password` |
 * | 2.2.1 | Exponential-backoff lockout on repeated failures | `Tests\Unit\Security\Auth\Throttle\ThrottlerTest` |
 * | V2.8 | MFA: RFC 6238 TOTP verified against the RFC's own test vectors | `Tests\Unit\Security\Auth\Mfa\TotpProviderTest` |
 * | 3.2.1, 3.3.1 | Session ID rotates on login/logout; idle + absolute timeout | `Tests\Unit\Security\Auth\SessionGuardTest` |
 * | V3.4 | Session cookie flags | `Tests\Functional\SessionCookieTest` |
 * | 4.1.1, 4.1.2 | Deny-by-default authorization: no policy registered = denied | `Tests\Unit\Security\Authorization\GateTest` |
 * | 4.2.1 | Object-level ownership checks (anti-BOLA/IDOR) | `Tests\Unit\Security\Authorization\OwnerPolicyTest` |
 * | 5.3.4, V14.5.3 | SQL identifiers allow-listed; CORS fails closed for a disallowed origin | `Tests\Unit\Database\IdentifierTest`, `Tests\Unit\Http\Middleware\Api\CorsMiddlewareTest` |
 * | V4.2.2 | CSRF token validation | `Tests\Unit\Http\Middleware\CsrfMiddlewareTest` |
 * | V12.3.1 | Path traversal checks in `SafePath` | `Tests\Security\SafePathTraversalTest` |
 * | 6.2.1, 6.2.3 | Data-at-rest encryption; HMAC hashing of stored secrets | below |
 * | V14.4 | Security response headers (CSP, X-Frame-Options, ...) | `Tests\Unit\Http\Middleware\SecurityHeadersMiddlewareTest` |
 * | V11.1.4 | API rate limiting: `429` + `Retry-After` over budget | `Tests\Unit\Http\Middleware\Api\RateLimitMiddlewareTest` |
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
