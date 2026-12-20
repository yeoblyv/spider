<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Auth\SessionGuard;
use Spider\Security\Auth\Throttle\Throttler;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Auth\Throttle\InMemoryThrottleStore;
use Tests\Fixtures\Security\Password\CountingPasswordHasher;

/**
 * Login throttling must hold against the cheap ways around it: changing the
 * case of the login, changing the client address, and logging into another
 * account to reset the address budget. It must also not let a handful of
 * guesses lock an owner out from every network.
 */
final class LoginThrottleTest extends TestCase
{
    private InMemoryCredentialStore $credentials;
    private InMemoryThrottleStore $store;
    private CountingPasswordHasher $hasher;
    private FixedClock $clock;

    protected function setUp(): void
    {
        $this->hasher = new CountingPasswordHasher();
        $this->credentials = new InMemoryCredentialStore();
        $this->credentials->register('alice@example.com', new TestIdentity('1'), $this->hasher->hash('alice-password'));
        $this->credentials->register('bob@example.com', new TestIdentity('2'), $this->hasher->hash('bob-password'));
        $this->store = new InMemoryThrottleStore();
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-12-20T10:00:00+00:00'));
        $this->hasher->verifications = 0;
    }

    private function guard(string $clientIp): SessionGuard
    {
        return new SessionGuard(new InMemorySession(), $this->credentials, $this->hasher, new Throttler($this->store, $this->clock), $this->clock, $clientIp);
    }

    private function attempt(string $login, string $password, string $clientIp): bool
    {
        try {
            $this->guard($clientIp)->attempt($login, $password);

            return true;
        } catch (AuthenticationException) {
            return false;
        }
    }

    public function test_case_variants_from_fresh_addresses_share_one_account_budget(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $this->attempt($this->variant($i % 50), "guess-{$i}", '198.51.100.' . $i);
        }

        self::assertLessThanOrEqual(51, $this->hasher->verifications);
    }

    public function test_a_successful_login_does_not_reset_the_address_budget(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->attempt("user{$i}@example.com", 'guess', '198.51.100.7');
        }

        self::assertTrue($this->attempt('bob@example.com', 'bob-password', '198.51.100.7'));
        self::assertSame(5, $this->store->get('ip:198.51.100.7')?->attempts);
    }

    public function test_an_account_is_locked_everywhere_only_after_its_account_budget(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->attempt('alice@example.com', "guess-{$i}", '198.51.100.7');
        }
        self::assertTrue($this->attempt('alice@example.com', 'alice-password', '203.0.113.9'));

        for ($i = 0; $i < 51; $i++) {
            $this->attempt('alice@example.com', "guess-{$i}", "192.0.2.{$i}");
        }
        self::assertFalse($this->attempt('alice@example.com', 'alice-password', '203.0.113.200'));
    }

    /** One of 50 distinct spellings of alice@example.com: leading spaces and upper-cased letters. */
    private function variant(int $n): string
    {
        $letters = str_split('alice');
        foreach ($letters as $position => $letter) {
            if ((intdiv($n, 5) >> $position) & 1) {
                $letters[$position] = strtoupper($letter);
            }
        }

        return str_repeat(' ', $n % 5) . implode('', $letters) . '@example.com ';
    }
}
