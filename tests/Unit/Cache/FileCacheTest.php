<?php

declare(strict_types=1);

namespace Tests\Unit\Cache;

use Psr\SimpleCache\CacheInterface;
use Spider\Cache\FileCache;
use Tests\Contract\SimpleCacheContractTestCase;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Clock\MutableClock;

final class FileCacheTest extends SimpleCacheContractTestCase
{
    private string $dir;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/spider-file-cache-test-' . bin2hex(random_bytes(8));
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
    }

    protected function cache(): CacheInterface
    {
        return new FileCache($this->dir, new FixedClock($this->now));
    }

    public function test_it_creates_the_cache_directory_if_missing(): void
    {
        self::assertDirectoryDoesNotExist($this->dir);

        new FileCache($this->dir, new FixedClock($this->now));

        self::assertDirectoryExists($this->dir);
    }

    public function test_a_value_survives_a_new_instance_pointed_at_the_same_directory(): void
    {
        (new FileCache($this->dir, new FixedClock($this->now)))->set('key', 'value');

        $again = new FileCache($this->dir, new FixedClock($this->now));
        self::assertSame('value', $again->get('key'));
    }

    public function test_a_value_expires_after_its_ttl(): void
    {
        $clock = new MutableClock($this->now);
        $cache = new FileCache($this->dir, $clock);
        $cache->set('key', 'value', 60);

        $clock->set($this->now->modify('+61 seconds'));

        self::assertNull($cache->get('key'));
        self::assertFalse($cache->has('key'));
    }

    public function test_a_null_ttl_never_expires(): void
    {
        $cache = new FileCache($this->dir, new MutableClock($this->now));
        $cache->set('key', 'value', null);

        self::assertTrue($cache->has('key'));
    }
}
