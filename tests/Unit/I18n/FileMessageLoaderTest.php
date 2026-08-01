<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;
use Spider\I18n\FileMessageLoader;

final class FileMessageLoaderTest extends TestCase
{
    private string $baseDir;

    protected function setUp(): void
    {
        $this->baseDir = sys_get_temp_dir() . '/spider-file-message-loader-test-' . bin2hex(random_bytes(8));
        mkdir($this->baseDir . '/en', 0755, true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->baseDir . '/en/*.php') ?: []);
        @rmdir($this->baseDir . '/en');
        @rmdir($this->baseDir);
    }

    public function test_it_loads_a_messages_file(): void
    {
        file_put_contents($this->baseDir . '/en/messages.php', "<?php\nreturn ['welcome' => 'Welcome!'];\n");

        $loader = new FileMessageLoader($this->baseDir);

        self::assertSame(['welcome' => 'Welcome!'], $loader->load('en', 'messages'));
    }

    public function test_a_missing_file_returns_an_empty_array(): void
    {
        $loader = new FileMessageLoader($this->baseDir);

        self::assertSame([], $loader->load('en', 'messages'));
    }

    public function test_a_file_not_returning_an_array_throws(): void
    {
        file_put_contents($this->baseDir . '/en/messages.php', "<?php\nreturn 'not an array';\n");
        $loader = new FileMessageLoader($this->baseDir);

        $this->expectException(\RuntimeException::class);

        $loader->load('en', 'messages');
    }
}
