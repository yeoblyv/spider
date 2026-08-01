<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth\Mfa;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\Mfa\Base32;
use Spider\Security\Auth\Mfa\TotpProvider;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Security\Auth\Mfa\InMemoryTotpSecretRepository;
use Tests\Fixtures\Security\Auth\TestIdentity;

final class TotpProviderTest extends TestCase
{
    private const RFC6238_ASCII_SECRET = '12345678901234567890';

    /**
     * RFC 6238 Appendix B test vectors (HMAC-SHA1, 8 digits, 30s step, T0=0).
     *
     * @return iterable<array{0: int, 1: string}>
     */
    public static function rfc6238Vectors(): iterable
    {
        yield 'T=59' => [59, '94287082'];
        yield 'T=1111111109' => [1111111109, '07081804'];
        yield 'T=2000000000' => [2000000000, '69279037'];
    }

    /** @dataProvider rfc6238Vectors */
    public function test_it_matches_the_rfc6238_test_vectors(int $unixTime, string $expectedCode): void
    {
        $identity = new TestIdentity();
        $secrets = new InMemoryTotpSecretRepository();
        $secrets->enroll($identity, Base32::encode(self::RFC6238_ASCII_SECRET));

        $provider = new TotpProvider($secrets, new FixedClock(new \DateTimeImmutable("@{$unixTime}")), digits: 8, window: 0);

        self::assertTrue($provider->verify($identity, $expectedCode));
    }

    public function test_an_incorrect_code_is_rejected(): void
    {
        $identity = new TestIdentity();
        $secrets = new InMemoryTotpSecretRepository();
        $secrets->enroll($identity, Base32::encode(self::RFC6238_ASCII_SECRET));

        $provider = new TotpProvider($secrets, new FixedClock(new \DateTimeImmutable('@59')), digits: 8, window: 0);

        self::assertFalse($provider->verify($identity, '00000000'));
    }

    public function test_an_unenrolled_identity_is_never_verified(): void
    {
        $provider = new TotpProvider(new InMemoryTotpSecretRepository(), new FixedClock());

        self::assertFalse($provider->verify(new TestIdentity(), '123456'));
        self::assertFalse($provider->isEnrolled(new TestIdentity()));
    }

    public function test_is_enrolled_reflects_the_repository(): void
    {
        $identity = new TestIdentity();
        $secrets = new InMemoryTotpSecretRepository();

        self::assertFalse((new TotpProvider($secrets, new FixedClock()))->isEnrolled($identity));

        $secrets->enroll($identity, TotpProvider::generateSecret());

        self::assertTrue((new TotpProvider($secrets, new FixedClock()))->isEnrolled($identity));
    }

    public function test_a_code_one_step_off_is_accepted_within_the_window(): void
    {
        $identity = new TestIdentity();
        $secrets = new InMemoryTotpSecretRepository();
        $secrets->enroll($identity, Base32::encode(self::RFC6238_ASCII_SECRET));

        // The T=59 vector's code, verified one step (30s) later than T=59.
        $provider = new TotpProvider($secrets, new FixedClock(new \DateTimeImmutable('@89')), digits: 8, window: 1);

        self::assertTrue($provider->verify($identity, '94287082'));
    }

    public function test_a_code_one_step_off_is_rejected_outside_the_window(): void
    {
        $identity = new TestIdentity();
        $secrets = new InMemoryTotpSecretRepository();
        $secrets->enroll($identity, Base32::encode(self::RFC6238_ASCII_SECRET));

        $provider = new TotpProvider($secrets, new FixedClock(new \DateTimeImmutable('@89')), digits: 8, window: 0);

        self::assertFalse($provider->verify($identity, '94287082'));
    }

    public function test_generate_secret_returns_a_decodable_base32_string(): void
    {
        $secret = TotpProvider::generateSecret();

        self::assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
        self::assertSame(20, strlen(Base32::decode($secret)));
    }
}
