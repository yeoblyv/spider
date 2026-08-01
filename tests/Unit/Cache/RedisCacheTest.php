<?php

declare(strict_types=1);

namespace Tests\Unit\Cache;

use Psr\SimpleCache\CacheInterface;
use Spider\Cache\RedisCache;
use Tests\Contract\SimpleCacheContractTestCase;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;

final class RedisCacheTest extends SimpleCacheContractTestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    protected function cache(): CacheInterface
    {
        return new RedisCache(new InMemoryRedisClient(new MutableClock($this->now)));
    }

    public function test_a_value_expires_after_its_ttl(): void
    {
        $clock = new MutableClock($this->now);
        $cache = new RedisCache(new InMemoryRedisClient($clock));
        $cache->set('key', 'value', 60);

        $clock->set($this->now->modify('+61 seconds'));

        self::assertNull($cache->get('key'));
        self::assertFalse($cache->has('key'));
    }

    public function test_a_null_ttl_never_expires(): void
    {
        $cache = new RedisCache(new InMemoryRedisClient(new MutableClock($this->now)));
        $cache->set('key', 'value', null);

        self::assertTrue($cache->has('key'));
    }

    public function test_stored_values_are_serialized_so_any_type_survives(): void
    {
        $cache = new RedisCache(new InMemoryRedisClient(new MutableClock($this->now)));
        $cache->set('key', ['a' => 1, 'b' => false, 'c' => null]);

        self::assertSame(['a' => 1, 'b' => false, 'c' => null], $cache->get('key'));
    }

    public function test_a_genuine_stored_false_is_distinguished_from_a_miss(): void
    {
        $cache = new RedisCache(new InMemoryRedisClient(new MutableClock($this->now)));
        $cache->set('key', false);

        self::assertFalse($cache->get('key', 'default'));
    }

    public function test_different_cache_instances_share_the_same_underlying_keys(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $a = new RedisCache($redis);
        $b = new RedisCache($redis);

        $a->set('key', 'value');

        self::assertSame('value', $b->get('key'));
    }

    public function test_a_custom_prefix_keeps_two_caches_isolated_on_the_same_redis(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $a = new RedisCache($redis, 'app-a:');
        $b = new RedisCache($redis, 'app-b:');

        $a->set('key', 'value-a');
        $b->set('key', 'value-b');

        self::assertSame('value-a', $a->get('key'));
        self::assertSame('value-b', $b->get('key'));
    }

    public function test_clear_only_removes_keys_under_this_caches_prefix(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $mine = new RedisCache($redis, 'mine:');
        $other = new RedisCache($redis, 'other:');
        $mine->set('a', 1);
        $other->set('b', 2);

        $mine->clear();

        self::assertFalse($mine->has('a'));
        self::assertTrue($other->has('b'));
    }
}
