<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Audit;

use PHPUnit\Framework\TestCase;
use Spider\Security\Audit\Psr3AuditLogger;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Log\InMemoryLogger;
use Tests\Fixtures\Security\Auth\TestIdentity;

/** A context value with __toString(), for exercising Psr3AuditLogger's context sanitization. */
final class StringableContextValue
{
    public function __toString(): string
    {
        return 'dummy_object_string';
    }
}

/** A context value with no __toString(), falling back to its class name during sanitization. */
final class PlainContextValue
{
}

final class Psr3AuditLoggerTest extends TestCase
{
    /** @return array<string, mixed> The decoded entry the logger wrote at $level. */
    private static function entry(InMemoryLogger $logger, string $level = 'notice'): array
    {
        $record = $logger->last();
        self::assertNotNull($record);
        self::assertSame($level, $record['level']);

        return json_decode($record['message'], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_it_logs_structured_json_and_replaces_objects_by_their_class(): void
    {
        $logger = new InMemoryLogger();

        (new Psr3AuditLogger($logger))->log('user.login', new TestIdentity(123), 'System', [
            'obj1' => new StringableContextValue(),
            'obj2' => new PlainContextValue(),
            'nested' => ['key' => 'value'],
        ]);

        $data = self::entry($logger);
        self::assertSame('user.login', $data['action']);
        self::assertSame('123', $data['actor_id']);
        self::assertSame('System', $data['resource']);
        self::assertSame(StringableContextValue::class, $data['context']['obj1']);
        self::assertSame(PlainContextValue::class, $data['context']['obj2']);
        self::assertSame('value', $data['context']['nested']['key']);
    }

    public function test_a_null_actor_is_logged_as_null(): void
    {
        $logger = new InMemoryLogger();

        (new Psr3AuditLogger($logger))->log('cron.run', null, 'System');

        self::assertArrayHasKey('actor_id', self::entry($logger));
        self::assertNull(self::entry($logger)['actor_id']);
    }

    public function test_the_timestamp_comes_from_the_clock_in_utc(): void
    {
        $logger = new InMemoryLogger();
        $clock = new FixedClock(new \DateTimeImmutable('2026-12-20T15:30:00+02:00'));

        (new Psr3AuditLogger($logger, $clock))->log('x', null, 'y');

        self::assertSame('2026-12-20T13:30:00+00:00', self::entry($logger)['timestamp']);
    }

    public function test_the_level_is_configurable(): void
    {
        $logger = new InMemoryLogger();

        (new Psr3AuditLogger($logger, level: 'warning'))->log('x', null, 'y');

        self::entry($logger, 'warning');
    }
}
