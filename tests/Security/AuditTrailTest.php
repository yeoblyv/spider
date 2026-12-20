<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Spider\Container\Container;
use Spider\Observability\Alerting\WebhookAlertNotifier;
use Spider\Security\Audit\AuditLoggerInterface;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Auth\SessionGuard;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Password\Argon2PasswordHasher;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Auth\Throttle\InMemoryThrottleStore;
use Tests\Functional\Support\SkeletonApp;

/**
 * Security events must survive a production log threshold, and alerts,
 * which leave the system for chat and paging, must carry no personal data
 * and no chat markup an attacker typed into a login form.
 */
final class AuditTrailTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_the_skeleton_writes_audit_entries_to_their_own_file_past_a_warning_threshold(): void
    {
        foreach (['APP_ENV' => 'prod', 'APP_DEBUG' => 'false', 'LOG_LEVEL' => 'warning', 'APP_KEY' => base64_encode(str_repeat('k', 32))] as $name => $value) {
            putenv("{$name}={$value}");
        }
        /** @var Container $container */
        $container = require SkeletonApp::root() . '/bootstrap.php';
        $marker = 'audit.test.' . bin2hex(random_bytes(6));
        $date = $container->get(ClockInterface::class)->now()->format('Y-m-d');
        $logs = SkeletonApp::root() . '/Private/Logs';

        $container->get(LoggerInterface::class)->info($marker . ' application info');
        $container->get(AuditLoggerInterface::class)->log($marker, new TestIdentity('1'), 'session', ['client_ip' => '203.0.113.7']);

        $audit = (string) @file_get_contents("{$logs}/prod.audit-{$date}.log");
        $application = (string) @file_get_contents("{$logs}/prod.spider-{$date}.log");
        self::assertSame(1, substr_count($audit, '"action":"' . $marker . '"'));
        self::assertStringNotContainsString($marker, $application);
    }

    public function test_lockout_alerts_carry_no_login_id_ip_or_markup(): void
    {
        /** @var \ArrayObject<int, string> $payloads */
        $payloads = new \ArrayObject();
        $alerts = new WebhookAlertNotifier('https://hooks.example.test/secret', transport: static function (string $url, string $payload) use ($payloads): void {
            $payloads[] = $payload;
        });
        $clock = new FixedClock(new \DateTimeImmutable('2026-12-20T10:00:00+00:00'));
        $credentials = new InMemoryCredentialStore();
        $hasher = new Argon2PasswordHasher('pepper', ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1]);
        $guard = new SessionGuard(
            new InMemorySession(),
            $credentials,
            $hasher,
            new Throttler(new InMemoryThrottleStore(), $clock, alerts: $alerts),
            $clock,
            '203.0.113.7',
        );

        for ($i = 0; $i < 4; $i++) {
            try {
                $guard->attempt('jane@example.com <!channel>', 'guess-' . $i);
            } catch (AuthenticationException) {
            }
        }

        self::assertNotEmpty($payloads->getArrayCopy());
        $sent = implode("\n", $payloads->getArrayCopy());
        foreach (['jane@example.com', '<!channel>', '203.0.113.7'] as $personal) {
            self::assertStringNotContainsString($personal, $sent);
        }
    }
}
