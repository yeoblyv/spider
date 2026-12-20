<?php

declare(strict_types=1);

namespace Tests\Unit\Http\RateLimit;

use PHPUnit\Framework\TestCase;
use Spider\Http\RateLimit\RedisRateLimiter;
use Spider\Redis\RedisClientInterface;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;

final class RedisRateLimiterTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    public function test_the_first_hit_is_allowed(): void
    {
        $limiter = new RedisRateLimiter(new InMemoryRedisClient(new FixedClock($this->now)));

        $decision = $limiter->hit('k', limit: 5, windowSeconds: 60);

        self::assertTrue($decision->allowed);
        self::assertSame(4, $decision->remaining);
    }

    public function test_hits_beyond_the_limit_are_denied(): void
    {
        $limiter = new RedisRateLimiter(new InMemoryRedisClient(new FixedClock($this->now)));
        for ($i = 0; $i < 3; $i++) {
            $limiter->hit('k', limit: 3, windowSeconds: 60);
        }

        $decision = $limiter->hit('k', limit: 3, windowSeconds: 60);

        self::assertFalse($decision->allowed);
        self::assertSame(0, $decision->remaining);
    }

    public function test_the_window_resets_after_it_expires(): void
    {
        $clock = new MutableClock($this->now);
        $limiter = new RedisRateLimiter(new InMemoryRedisClient($clock));
        for ($i = 0; $i < 3; $i++) {
            $limiter->hit('k', limit: 3, windowSeconds: 60);
        }
        self::assertFalse($limiter->hit('k', limit: 3, windowSeconds: 60)->allowed);

        $clock->set($this->now->modify('+61 seconds'));
        self::assertTrue($limiter->hit('k', limit: 3, windowSeconds: 60)->allowed);
    }

    public function test_different_keys_are_limited_independently(): void
    {
        $limiter = new RedisRateLimiter(new InMemoryRedisClient(new FixedClock($this->now)));

        self::assertTrue($limiter->hit('a', limit: 1, windowSeconds: 60)->allowed);
        self::assertTrue($limiter->hit('b', limit: 1, windowSeconds: 60)->allowed);
    }

    public function test_retry_after_reflects_the_remaining_window_time(): void
    {
        $clock = new MutableClock($this->now);
        $limiter = new RedisRateLimiter(new InMemoryRedisClient($clock));
        $limiter->hit('k', limit: 1, windowSeconds: 60);

        $clock->set($this->now->modify('+10 seconds'));
        $decision = $limiter->hit('k', limit: 1, windowSeconds: 60);

        self::assertFalse($decision->allowed);
        self::assertSame(50, $decision->retryAfterSeconds);
    }

    public function test_a_custom_prefix_keeps_two_limiters_isolated_on_the_same_redis(): void
    {
        $redis = new InMemoryRedisClient(new FixedClock($this->now));
        $a = new RedisRateLimiter($redis, 'app-a:');
        $b = new RedisRateLimiter($redis, 'app-b:');

        $a->hit('k', limit: 1, windowSeconds: 60);

        self::assertTrue($b->hit('k', limit: 1, windowSeconds: 60)->allowed);
    }

    public function test_a_counter_left_without_expiry_gets_one_on_the_next_hit(): void
    {
        $clock = new MutableClock($this->now);
        $redis = new InMemoryRedisClient($clock);
        for ($i = 0; $i < 5; $i++) {
            $redis->incr('ratelimit:k');
        }
        $limiter = new RedisRateLimiter($redis);

        $decision = $limiter->hit('k', limit: 5, windowSeconds: 60);

        self::assertFalse($decision->allowed);
        self::assertSame(60, $decision->retryAfterSeconds);
        self::assertSame(60, $redis->ttl('ratelimit:k'));

        $clock->set($this->now->modify('+61 seconds'));
        self::assertTrue($limiter->hit('k', limit: 5, windowSeconds: 60)->allowed);
    }

    public function test_prune_returns_zero_without_calling_redis(): void
    {
        $redis = $this->createMock(RedisClientInterface::class);
        $redis->expects(self::never())->method(self::anything());

        self::assertSame(0, (new RedisRateLimiter($redis))->prune(new \DateTimeImmutable('2026-01-15T12:00:00+00:00')));
    }
}
