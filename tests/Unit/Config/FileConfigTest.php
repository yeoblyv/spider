<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use Spider\Config\FileConfig;
use Spider\Config\Parser\JsonParser;

final class FileConfigTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'spider-config-test-') . '.json';
        file_put_contents($this->file, json_encode(['app_name' => 'Spider', 'debug' => true]));
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    public function test_all_returns_every_loaded_setting(): void
    {
        $config = new FileConfig([$this->file], [new JsonParser()]);

        self::assertSame(['app_name' => 'Spider', 'debug' => true], $config->all());
    }
}
