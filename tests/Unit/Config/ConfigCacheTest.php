<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use Spider\Cache\ArrayCache;
use Spider\Config\ConfigCache;
use Tests\Fixtures\Clock\FixedClock;

final class ConfigCacheTest extends TestCase
{
    private ConfigCache $configCache;

    protected function setUp(): void
    {
        $this->configCache = new ConfigCache(new ArrayCache(new FixedClock()));
    }

    public function test_has_is_false_before_anything_is_stored(): void
    {
        self::assertFalse($this->configCache->has());
    }

    public function test_stored_settings_round_trip(): void
    {
        $this->configCache->store(['mysql' => ['host' => 'localhost'], 'app_name' => 'Spider']);

        self::assertTrue($this->configCache->has());
        $config = $this->configCache->load();

        self::assertSame(['host' => 'localhost'], $config->get('mysql'));
        self::assertSame('Spider', $config->get('app_name'));
    }

    public function test_load_without_a_stored_cache_returns_an_empty_config(): void
    {
        $config = $this->configCache->load();

        self::assertFalse($config->has('anything'));
    }

    public function test_clear_removes_the_stored_cache(): void
    {
        $this->configCache->store(['a' => 1]);

        $this->configCache->clear();

        self::assertFalse($this->configCache->has());
    }
}
