<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth\Throttle;

use PHPUnit\Framework\TestCase;
use Spider\Redis\RedisClientInterface;
use Spider\Security\Auth\Throttle\RedisThrottleStore;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;
use Tests\Fixtures\Redis\RacingRedisClient;

final class RedisThrottleStoreTest extends TestCase
{
    public function test_an_unknown_key_returns_null(): void
    {
        $store = new RedisThrottleStore(new InMemoryRedisClient(new FixedClock()));

        self::assertNull($store->get('k'));
    }

    public function test_increment_creates_and_then_updates_state(): void
    {
        $store = new RedisThrottleStore(new InMemoryRedisClient(new FixedClock()));
        $when = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');

        $store->increment('k', $when);
        $state = $store->increment('k', $when->modify('+1 second'));

        self::assertSame(2, $state->attempts);
        self::assertSame($when->modify('+1 second')->getTimestamp(), $state->lastAttemptAt->getTimestamp());
    }

    public function test_get_reflects_the_persisted_state(): void
    {
        $store = new RedisThrottleStore(new InMemoryRedisClient(new FixedClock()));
        $when = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $store->increment('k', $when);

        $state = $store->get('k');

        self::assertNotNull($state);
        self::assertSame(1, $state->attempts);
        self::assertSame($when->getTimestamp(), $state->lastAttemptAt->getTimestamp());
    }

    public function test_clear_removes_the_state(): void
    {
        $store = new RedisThrottleStore(new InMemoryRedisClient(new FixedClock()));
        $store->increment('k', new \DateTimeImmutable());

        $store->clear('k');

        self::assertNull($store->get('k'));
    }

    public function test_different_keys_are_tracked_independently(): void
    {
        $store = new RedisThrottleStore(new InMemoryRedisClient(new FixedClock()));
        $when = new \DateTimeImmutable();
        $store->increment('a', $when);
        $store->increment('b', $when);
        $store->increment('b', $when);

        self::assertSame(1, $store->get('a')->attempts);
        self::assertSame(2, $store->get('b')->attempts);
    }

    public function test_a_custom_prefix_keeps_two_stores_isolated_on_the_same_redis(): void
    {
        $redis = new InMemoryRedisClient(new FixedClock());
        $a = new RedisThrottleStore($redis, 'app-a:');
        $b = new RedisThrottleStore($redis, 'app-b:');

        $a->increment('k', new \DateTimeImmutable());

        self::assertNull($b->get('k'));
    }

    public function test_a_parallel_increment_is_not_lost(): void
    {
        $redis = new InMemoryRedisClient(new FixedClock());
        $when = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $other = new RedisThrottleStore($redis);
        $racing = new RacingRedisClient($redis, static fn () => $other->increment('k', $when));

        $state = (new RedisThrottleStore($racing))->increment('k', $when);

        self::assertTrue($racing->fired());
        self::assertSame(2, $state->attempts);
        self::assertSame(2, $other->get('k')?->attempts);
    }

    public function test_clear_removes_the_counter_the_timestamp_and_a_legacy_hash(): void
    {
        $redis = new InMemoryRedisClient(new FixedClock());
        $redis->hset('throttle:k', 'attempts', '3');
        $store = new RedisThrottleStore($redis);
        $store->increment('k', new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));

        $store->clear('k');

        self::assertNull($store->get('k'));
        self::assertSame([], $redis->keys('throttle:k*'));
    }

    public function test_prune_returns_zero_without_calling_redis(): void
    {
        $redis = $this->createMock(RedisClientInterface::class);
        $redis->expects(self::never())->method(self::anything());

        self::assertSame(0, (new RedisThrottleStore($redis))->prune(new \DateTimeImmutable('2026-01-15T12:00:00+00:00')));
    }
}
