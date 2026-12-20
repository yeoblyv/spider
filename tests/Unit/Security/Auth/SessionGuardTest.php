<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Auth\SessionGuard;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Csrf\CsrfTokenManager;
use Spider\Security\Password\Argon2PasswordHasher;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Security\Audit\InMemoryAuditLogger;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Auth\Throttle\InMemoryThrottleStore;
use Tests\Fixtures\Security\Password\CountingPasswordHasher;

final class SessionGuardTest extends TestCase
{
    private const FAST_ARGON2 = ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1];

    private InMemorySession $session;
    private InMemoryCredentialStore $credentials;
    private Argon2PasswordHasher $passwords;
    private InMemoryThrottleStore $throttleStore;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->session = new InMemorySession();
        $this->credentials = new InMemoryCredentialStore();
        $this->passwords = new Argon2PasswordHasher('pepper', self::FAST_ARGON2);
        $this->throttleStore = new InMemoryThrottleStore();
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');

        $this->credentials->register('alice@example.com', new TestIdentity('1'), $this->passwords->hash('correct-password'));
    }

    private function guard(
        ?\DateTimeImmutable $now = null,
        int $idleTimeoutSeconds = 1800,
        int $absoluteTimeoutSeconds = 43200,
        string $clientIp = '203.0.113.1',
    ): SessionGuard {
        $clock = new FixedClock($now ?? $this->now);
        return new SessionGuard(
            $this->session,
            $this->credentials,
            $this->passwords,
            new Throttler($this->throttleStore, $clock),
            $clock,
            $clientIp,
            $idleTimeoutSeconds,
            $absoluteTimeoutSeconds,
        );
    }

    public function test_a_correct_login_returns_the_identity_and_marks_the_guard_checked(): void
    {
        $guard = $this->guard();

        $identity = $guard->attempt('alice@example.com', 'correct-password');

        self::assertSame('1', $identity->id());
        self::assertTrue($guard->check());
    }

    public function test_login_rotates_the_session_id(): void
    {
        $this->guard()->attempt('alice@example.com', 'correct-password');

        self::assertSame(1, $this->session->regenerations());
    }

    public function test_a_wrong_password_throws_and_does_not_authenticate(): void
    {
        $guard = $this->guard();

        try {
            $guard->attempt('alice@example.com', 'wrong-password');
            self::fail('Expected AuthenticationException.');
        } catch (AuthenticationException) {
            // Expected.
        }

        self::assertFalse($guard->check());
    }

    public function test_an_unknown_identifier_throws_the_same_message_as_a_wrong_password(): void
    {
        $unknownMessage = null;
        $wrongPasswordMessage = null;

        try {
            $this->guard()->attempt('nobody@example.com', 'whatever');
        } catch (AuthenticationException $e) {
            $unknownMessage = $e->getMessage();
        }

        try {
            $this->guard()->attempt('alice@example.com', 'wrong-password');
        } catch (AuthenticationException $e) {
            $wrongPasswordMessage = $e->getMessage();
        }

        self::assertNotNull($unknownMessage);
        self::assertSame($wrongPasswordMessage, $unknownMessage);
    }

    public function test_repeated_failures_past_the_free_budget_lock_out_the_identifier(): void
    {
        for ($i = 0; $i < 4; $i++) {
            try {
                $this->guard()->attempt('alice@example.com', 'wrong-password');
            } catch (AuthenticationException) {
            }
        }

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Too many attempts. Try again later.');
        $this->guard()->attempt('alice@example.com', 'correct-password');
    }

    public function test_a_successful_login_clears_the_account_keys_but_not_the_address_key(): void
    {
        for ($i = 0; $i < 2; $i++) {
            try {
                $this->guard()->attempt('alice@example.com', 'wrong-password');
            } catch (AuthenticationException) {
            }
        }

        $identity = $this->guard()->attempt('alice@example.com', 'correct-password');

        self::assertSame('1', $identity->id());
        self::assertSame(['ip:203.0.113.1'], $this->throttleStore->keys());
        self::assertSame(2, $this->throttleStore->get('ip:203.0.113.1')?->attempts);
    }

    public function test_check_is_false_before_any_login(): void
    {
        self::assertFalse($this->guard()->check());
    }

    public function test_check_is_false_after_the_idle_timeout_elapses(): void
    {
        $this->guard($this->now, idleTimeoutSeconds: 60)->attempt('alice@example.com', 'correct-password');

        $later = $this->guard($this->now->modify('+61 seconds'), idleTimeoutSeconds: 60);
        self::assertFalse($later->check());
    }

    public function test_check_is_false_after_the_absolute_timeout_elapses_even_with_recent_activity(): void
    {
        $this->guard($this->now, absoluteTimeoutSeconds: 100)->attempt('alice@example.com', 'correct-password');

        $later = $this->guard($this->now->modify('+101 seconds'), absoluteTimeoutSeconds: 100);
        self::assertFalse($later->check());
    }

    public function test_logout_clears_the_authenticated_state_and_rotates_the_session(): void
    {
        $guard = $this->guard();
        $guard->attempt('alice@example.com', 'correct-password');

        $guard->logout();

        self::assertFalse($guard->check());
        self::assertSame(2, $this->session->regenerations());
    }

    public function test_a_needs_rehash_hash_is_transparently_upgraded_on_login(): void
    {
        $weakHasher = new Argon2PasswordHasher('pepper', ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1]);
        $strongOptions = ['memory_cost' => 2048, 'time_cost' => 2, 'threads' => 1];
        $this->credentials->register('bob@example.com', new TestIdentity('2'), $weakHasher->hash('bobs-password'));

        $strongHasher = new Argon2PasswordHasher('pepper', $strongOptions);
        $clock = new FixedClock($this->now);
        $guard = new SessionGuard(
            $this->session,
            $this->credentials,
            $strongHasher,
            new Throttler($this->throttleStore, $clock),
            $clock,
            '203.0.113.1',
        );

        $guard->attempt('bob@example.com', 'bobs-password');

        $upgraded = $this->credentials->findByLoginId('bob@example.com');
        self::assertFalse($strongHasher->needsRehash($upgraded->passwordHash));
    }

    private function auditedGuard(InMemoryAuditLogger $audit): SessionGuard
    {
        $clock = new FixedClock($this->now);

        return new SessionGuard(
            $this->session,
            $this->credentials,
            $this->passwords,
            new Throttler($this->throttleStore, $clock),
            $clock,
            '203.0.113.1',
            audit: $audit,
        );
    }

    public function test_login_success_failure_and_logout_are_audited(): void
    {
        $audit = new InMemoryAuditLogger();
        $guard = $this->auditedGuard($audit);

        try {
            $guard->attempt('alice@example.com', 'wrong-password');
        } catch (AuthenticationException) {
        }
        try {
            $guard->attempt('nobody@example.com', 'whatever');
        } catch (AuthenticationException) {
        }
        $guard->attempt('alice@example.com', 'correct-password');
        $guard->logout();

        self::assertSame(['auth.login.failed', 'auth.login.failed', 'auth.login.succeeded', 'auth.logout'], $audit->actions());
        [$knownFailure, $unknownFailure, $success, $logout] = $audit->events();
        self::assertSame('1', $knownFailure['actor']?->id());
        self::assertNull($unknownFailure['actor']);
        self::assertSame(['reason' => 'invalid_credentials', 'client_ip' => '203.0.113.1'], $unknownFailure['context']);
        self::assertSame('session', $success['resource']);
        self::assertSame('1', $logout['actor']?->id());
        foreach (['nobody@example.com', 'alice@example.com', 'wrong-password', 'correct-password', 'whatever'] as $secret) {
            self::assertStringNotContainsString($secret, $audit->dump());
        }
    }

    public function test_a_throttled_attempt_is_audited_without_an_actor(): void
    {
        $audit = new InMemoryAuditLogger();
        $guard = $this->auditedGuard($audit);
        for ($i = 0; $i < 4; $i++) {
            try {
                $guard->attempt('alice@example.com', 'wrong-password');
            } catch (AuthenticationException) {
            }
        }

        try {
            $guard->attempt('alice@example.com', 'correct-password');
            self::fail('The attempt should be throttled.');
        } catch (AuthenticationException) {
        }

        $last = $audit->events()[array_key_last($audit->events())];
        self::assertSame('auth.login.failed', $last['action']);
        self::assertNull($last['actor']);
        self::assertSame('throttled', $last['context']['reason']);
    }

    public function test_the_csrf_token_rotates_on_login_and_logout(): void
    {
        $csrf = new CsrfTokenManager($this->session);
        $clock = new FixedClock($this->now);
        $guard = new SessionGuard(
            $this->session,
            $this->credentials,
            $this->passwords,
            new Throttler($this->throttleStore, $clock),
            $clock,
            '203.0.113.1',
            csrf: $csrf,
        );
        $beforeLogin = $csrf->token();

        $guard->attempt('alice@example.com', 'correct-password');
        $afterLogin = $csrf->token();
        $guard->logout();

        self::assertNotSame($beforeLogin, $afterLogin);
        self::assertNotSame($afterLogin, $csrf->token());
    }

    public function test_building_and_checking_a_guard_hashes_nothing(): void
    {
        $hasher = new CountingPasswordHasher();
        $clock = new FixedClock($this->now);
        $guard = new SessionGuard($this->session, $this->credentials, $hasher, new Throttler($this->throttleStore, $clock), $clock, '203.0.113.1');

        $guard->check();
        $guard->user();

        self::assertSame(0, $hasher->hashes);
    }

    public function test_an_unknown_login_still_runs_a_full_verification(): void
    {
        $hasher = new CountingPasswordHasher();
        $clock = new FixedClock($this->now);
        $guard = new SessionGuard($this->session, $this->credentials, $hasher, new Throttler($this->throttleStore, $clock), $clock, '203.0.113.1');

        try {
            $guard->attempt('nobody@example.com', 'whatever');
            self::fail('An unknown login must fail.');
        } catch (AuthenticationException $e) {
            self::assertSame('Invalid credentials.', $e->getMessage());
        }

        self::assertSame(1, $hasher->verifications);
        self::assertSame(0, $hasher->hashes);
    }

    public function test_case_and_whitespace_variants_share_one_hashed_account_key(): void
    {
        foreach (['Alice@Example.com', ' alice@example.com '] as $variant) {
            try {
                $this->guard()->attempt($variant, 'wrong-password');
            } catch (AuthenticationException) {
            }
        }

        $account = 'acct:' . hash('sha256', 'alice@example.com');
        self::assertSame(2, $this->throttleStore->get($account)?->attempts);
        foreach ($this->throttleStore->keys() as $key) {
            self::assertStringNotContainsStringIgnoringCase('alice', $key);
        }
    }

    public function test_failures_from_one_address_do_not_lock_the_owner_out_elsewhere(): void
    {
        for ($i = 0; $i < 4; $i++) {
            try {
                $this->guard(clientIp: '198.51.100.7')->attempt('alice@example.com', 'wrong-password');
            } catch (AuthenticationException) {
            }
        }

        try {
            $this->guard(clientIp: '198.51.100.7')->attempt('alice@example.com', 'correct-password');
            self::fail('The attacking address should be throttled for this account.');
        } catch (AuthenticationException $e) {
            self::assertSame('Too many attempts. Try again later.', $e->getMessage());
        }
        self::assertSame('1', $this->guard(clientIp: '203.0.113.9')->attempt('alice@example.com', 'correct-password')->id());
    }
}
