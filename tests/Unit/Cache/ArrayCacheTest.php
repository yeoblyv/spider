<?php

declare(strict_types=1);

namespace Tests\Unit\Cache;

use Psr\SimpleCache\CacheInterface;
use Spider\Cache\ArrayCache;
use Tests\Contract\SimpleCacheContractTestCase;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Clock\MutableClock;

final class ArrayCacheTest extends SimpleCacheContractTestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    protected function cache(): CacheInterface
    {
        return new ArrayCache(new FixedClock($this->now));
    }

    public function test_a_value_is_readable_before_its_ttl_elapses(): void
    {
        $cache = new ArrayCache(new MutableClock($this->now));
        $cache->set('key', 'value', 60);

        self::assertSame('value', $cache->get('key'));
    }

    public function test_a_value_expires_after_its_ttl(): void
    {
        $clock = new MutableClock($this->now);
        $cache = new ArrayCache($clock);
        $cache->set('key', 'value', 60);

        $clock->set($this->now->modify('+61 seconds'));

        self::assertNull($cache->get('key'));
        self::assertFalse($cache->has('key'));
    }

    public function test_a_null_ttl_never_expires(): void
    {
        $cache = new ArrayCache(new MutableClock($this->now));
        $cache->set('key', 'value', null);

        self::assertTrue($cache->has('key'));
    }

    public function test_a_date_interval_ttl_is_honored(): void
    {
        $clock = new MutableClock($this->now);
        $cache = new ArrayCache($clock);
        $cache->set('key', 'value', new \DateInterval('PT1H'));

        $clock->set($this->now->modify('+59 minutes'));
        self::assertTrue($cache->has('key'));

        $clock->set($this->now->modify('+61 minutes'));
        self::assertFalse($cache->has('key'));
    }
}
