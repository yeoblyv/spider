<?php

declare(strict_types=1);

namespace Tests\Unit\Redis;

use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;

final class InMemoryRedisClientTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    public function test_set_then_get_round_trips(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));

        $redis->set('key', 'value');

        self::assertSame('value', $redis->get('key'));
        self::assertTrue($redis->exists('key'));
    }

    public function test_a_missing_key_returns_null_and_is_not_exists(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));

        self::assertNull($redis->get('missing'));
        self::assertFalse($redis->exists('missing'));
    }

    public function test_setex_expires_after_its_ttl(): void
    {
        $clock = new MutableClock($this->now);
        $redis = new InMemoryRedisClient($clock);
        $redis->setex('key', 60, 'value');

        self::assertSame('value', $redis->get('key'));

        $clock->set($this->now->modify('+61 seconds'));
        self::assertNull($redis->get('key'));
    }

    public function test_expire_sets_a_ttl_on_an_existing_key(): void
    {
        $clock = new MutableClock($this->now);
        $redis = new InMemoryRedisClient($clock);
        $redis->set('key', 'value');

        $redis->expire('key', 60);
        $clock->set($this->now->modify('+61 seconds'));

        self::assertNull($redis->get('key'));
    }

    public function test_del_removes_and_reports_the_count(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $redis->set('a', '1');
        $redis->set('b', '2');

        self::assertSame(2, $redis->del('a', 'b', 'missing'));
        self::assertFalse($redis->exists('a'));
    }

    public function test_incr_starts_at_zero_and_accumulates(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));

        self::assertSame(1, $redis->incr('counter'));
        self::assertSame(2, $redis->incr('counter'));
    }

    public function test_list_push_and_pop_are_fifo(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $redis->rpush('list', 'a');
        $redis->rpush('list', 'b');

        self::assertSame('a', $redis->lpop('list'));
        self::assertSame('b', $redis->lpop('list'));
        self::assertNull($redis->lpop('list'));
    }

    public function test_hash_set_get_del(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $redis->hset('hash', 'field', 'value');

        self::assertSame('value', $redis->hget('hash', 'field'));

        $redis->hdel('hash', 'field');
        self::assertNull($redis->hget('hash', 'field'));
    }

    public function test_sorted_set_range_by_score_is_ascending(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $redis->zadd('zset', 30.0, 'c');
        $redis->zadd('zset', 10.0, 'a');
        $redis->zadd('zset', 20.0, 'b');

        self::assertSame(['a', 'b', 'c'], $redis->zrangebyscore('zset', 0, 100));
        self::assertSame(['a', 'b'], $redis->zrangebyscore('zset', 0, 25));
    }

    public function test_zrem_removes_a_member(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $redis->zadd('zset', 10.0, 'a');

        $redis->zrem('zset', 'a');

        self::assertSame([], $redis->zrangebyscore('zset', 0, 100));
    }
}
