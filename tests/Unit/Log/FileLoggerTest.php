<?php

declare(strict_types=1);

namespace Tests\Unit\Log;

use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Spider\Log\FileLogger;

final class FileLoggerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-filelogger-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function test_it_creates_the_log_directory_on_first_use(): void
    {
        self::assertDirectoryDoesNotExist($this->dir);

        new FileLogger($this->dir);

        self::assertDirectoryExists($this->dir);
    }

    public function test_it_writes_an_interpolated_line_to_the_channel_file(): void
    {
        $logger = new FileLogger($this->dir, 'test');
        $logger->info('user {id} logged in', ['id' => 42]);

        $contents = $this->readLogFile('test');

        self::assertStringContainsString('user 42 logged in', $contents);
        self::assertStringContainsString('test.INFO', $contents);
    }

    public function test_it_drops_messages_below_the_configured_minimum_level(): void
    {
        $logger = new FileLogger($this->dir, 'test', LogLevel::WARNING);
        $logger->debug('should not appear');
        $logger->warning('should appear');

        $contents = $this->readLogFile('test');

        self::assertStringNotContainsString('should not appear', $contents);
        self::assertStringContainsString('should appear', $contents);
    }

    public function test_it_throws_for_an_unrecognized_level(): void
    {
        $logger = new FileLogger($this->dir);

        $this->expectException(InvalidArgumentException::class);

        $logger->log('not-a-real-level', 'message');
    }

    private function readLogFile(string $channel): string
    {
        $files = glob($this->dir . DIRECTORY_SEPARATOR . $channel . '-*.log') ?: [];
        self::assertNotEmpty($files, 'Expected a log file to have been written.');
        return (string)file_get_contents($files[0]);
    }
}
