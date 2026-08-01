<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Cache\ArrayCache;
use Spider\Config\ConfigCache;
use Spider\Config\FileConfig;
use Spider\Config\Parser\JsonParser;
use Spider\Console\Command\ConfigCacheCommand;
use Spider\Console\Command\ConfigClearCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Tests\Fixtures\Clock\FixedClock;

final class ConfigCacheCommandTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'spider-config-cache-cmd-') . '.json';
        file_put_contents($this->file, json_encode(['app_name' => 'Spider']));
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    public function test_config_cache_stores_the_merged_settings(): void
    {
        $config = new FileConfig([$this->file], [new JsonParser()]);
        $cache = new ConfigCache(new ArrayCache(new FixedClock()));

        $exit = (new ConfigCacheCommand($config, $cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertTrue($cache->has());
        self::assertSame('Spider', $cache->load()->get('app_name'));
    }

    public function test_config_clear_removes_a_stored_cache(): void
    {
        $config = new FileConfig([$this->file], [new JsonParser()]);
        $cache = new ConfigCache(new ArrayCache(new FixedClock()));
        $cache->store($config->all());

        $exit = (new ConfigClearCommand($cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertFalse($cache->has());
    }
}
