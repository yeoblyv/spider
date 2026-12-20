<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Log\FileLogger;
use Spider\Security\Auth\Credential;
use Spider\Security\Auth\CredentialStoreInterface;
use Spider\Security\Auth\Identity;
use Spider\Security\Auth\SessionGuard;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Password\Argon2PasswordHasher;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Security\Auth\Throttle\InMemoryThrottleStore;

/**
 * Log files must not become a channel for forged entries or leaked secrets:
 * logged input cannot start a line of its own, secret-looking context keys
 * are redacted, and a password passed to SessionGuard::attempt() does not
 * appear in the trace of an exception thrown while checking it, even with
 * argument capture enabled.
 */
final class LogSafetyTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-log-safety-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function test_a_logged_value_cannot_forge_a_log_entry(): void
    {
        (new FileLogger($this->dir, 'app'))->warning('Login failed for {user}', [
            'user' => "bob\n[2026-12-19 12:00:01] app.INFO: forged",
        ]);

        foreach (explode("\n", $this->log()) as $line) {
            self::assertStringStartsNotWith('[2026-12-19 12:00:01] app.INFO', $line);
        }
        self::assertStringContainsString('bob\n[2026-12-19 12:00:01] app.INFO: forged', $this->log());
    }

    public function test_secret_looking_context_values_are_redacted(): void
    {
        (new FileLogger($this->dir, 'app'))->info('x', ['password' => 'hunter2', 'nested' => ['api_key' => 'k-123']]);

        self::assertStringContainsString('[redacted]', $this->log());
        self::assertStringNotContainsString('hunter2', $this->log());
        self::assertStringNotContainsString('k-123', $this->log());
    }

    public function test_a_password_does_not_reach_a_logged_trace(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            $clock = new FixedClock(new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));
            $guard = new SessionGuard(
                new InMemorySession(),
                new class () implements CredentialStoreInterface {
                    public function findByLoginId(string $id): ?Credential
                    {
                        throw new \RuntimeException('Credential store unavailable');
                    }

                    public function findById(int|string $id): ?Identity
                    {
                        return null;
                    }

                    public function upgradeHash(Identity $identity, string $newHash): void
                    {
                    }
                },
                new Argon2PasswordHasher('pepper', ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1]),
                new Throttler(new InMemoryThrottleStore(), $clock),
                $clock,
                '203.0.113.1',
            );

            try {
                $guard->attempt('alice@example.com', 'hunter2');
                self::fail('The credential store should have thrown.');
            } catch (\RuntimeException $e) {
                (new FileLogger($this->dir, 'app'))->error('Login failed', ['exception' => $e]);
            }
        } finally {
            ini_set('zend.exception_ignore_args', $previous === false ? '1' : $previous);
        }

        self::assertStringContainsString('SessionGuard->attempt(', $this->log());
        self::assertStringNotContainsString('hunter2', $this->log());
    }

    private function log(): string
    {
        $files = glob($this->dir . DIRECTORY_SEPARATOR . 'app-*.log') ?: [];
        self::assertNotEmpty($files);

        return (string) file_get_contents($files[0]);
    }
}
