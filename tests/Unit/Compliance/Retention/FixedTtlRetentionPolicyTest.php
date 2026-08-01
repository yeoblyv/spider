<?php

declare(strict_types=1);

namespace Tests\Unit\Compliance\Retention;

use PHPUnit\Framework\TestCase;
use Spider\Compliance\Retention\FixedTtlRetentionPolicy;
use Tests\Fixtures\Clock\FixedClock;

final class FixedTtlRetentionPolicyTest extends TestCase
{
    public function test_a_record_younger_than_the_ttl_is_not_expired(): void
    {
        $now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $policy = new FixedTtlRetentionPolicy(
            new FixedClock($now),
            ttlSeconds: 90 * 86400,
            recordedAt: static fn (array $record): \DateTimeImmutable => $record['recorded_at']
        );

        $record = ['recorded_at' => $now->modify('-1 day')];

        self::assertFalse($policy->isExpired($record));
    }

    public function test_a_record_older_than_the_ttl_is_expired(): void
    {
        $now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $policy = new FixedTtlRetentionPolicy(
            new FixedClock($now),
            ttlSeconds: 90 * 86400,
            recordedAt: static fn (array $record): \DateTimeImmutable => $record['recorded_at']
        );

        $record = ['recorded_at' => $now->modify('-91 days')];

        self::assertTrue($policy->isExpired($record));
    }

    public function test_a_record_exactly_at_the_ttl_boundary_is_expired(): void
    {
        $now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $policy = new FixedTtlRetentionPolicy(
            new FixedClock($now),
            ttlSeconds: 3600,
            recordedAt: static fn (array $record): \DateTimeImmutable => $record['recorded_at']
        );

        $record = ['recorded_at' => $now->modify('-3600 seconds')];

        self::assertTrue($policy->isExpired($record));
    }

    public function test_it_reads_the_timestamp_from_an_object_record_too(): void
    {
        $now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $policy = new FixedTtlRetentionPolicy(
            new FixedClock($now),
            ttlSeconds: 3600,
            recordedAt: static fn (object $record): \DateTimeImmutable => $record->recordedAt
        );

        $record = new class ($now->modify('-2 hours')) {
            public function __construct(public readonly \DateTimeImmutable $recordedAt)
            {
            }
        };

        self::assertTrue($policy->isExpired($record));
    }

    public function test_get_ttl_seconds_returns_the_configured_value(): void
    {
        $policy = new FixedTtlRetentionPolicy(new FixedClock(), 3600, static fn (): \DateTimeImmutable => new \DateTimeImmutable());

        self::assertSame(3600, $policy->getTtlSeconds());
    }
}
