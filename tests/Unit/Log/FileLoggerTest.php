<?php

declare(strict_types=1);

namespace Tests\Unit\Log;

use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Spider\Log\FileLogger;
use Tests\Fixtures\Clock\FixedClock;

final class FileLoggerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-filelogger-' . bin2hex(random_bytes(8));
    }

    private ?string $previousErrorLog = null;

    protected function tearDown(): void
    {
        if ($this->previousErrorLog !== null) {
            ini_set('error_log', $this->previousErrorLog);
        }
        @chmod($this->dir, 0777);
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

    public function test_it_timestamps_lines_and_names_the_file_using_the_injected_clock(): void
    {
        $clock = new FixedClock(new \DateTimeImmutable('2026-03-04T05:06:07+00:00'));
        $logger = new FileLogger($this->dir, 'test', LogLevel::DEBUG, $clock);

        $logger->info('message');

        $file = $this->dir . DIRECTORY_SEPARATOR . 'test-2026-03-04.log';
        self::assertFileExists($file);
        self::assertStringContainsString('[2026-03-04 05:06:07]', (string)file_get_contents($file));
    }

    public function test_it_throws_for_an_unrecognized_level(): void
    {
        $logger = new FileLogger($this->dir);

        $this->expectException(InvalidArgumentException::class);

        $logger->log('not-a-real-level', 'message');
    }

    public function test_the_minimum_level_is_case_insensitive_and_accepts_aliases(): void
    {
        $logger = new FileLogger($this->dir, 'test', 'WARNING');
        $logger->info('dropped');
        $logger->warning('kept');
        (new FileLogger($this->dir, 'alias', ' warn '))->warning('alias kept');

        $contents = $this->readLogFile('test');
        self::assertStringNotContainsString('dropped', $contents);
        self::assertStringContainsString('kept', $contents);
        self::assertStringContainsString('alias kept', $this->readLogFile('alias'));
    }

    public function test_an_unknown_minimum_level_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FileLogger($this->dir, 'test', 'verbose');
    }

    public function test_a_throwable_is_written_with_its_trace_and_previous_exceptions(): void
    {
        $previous = new \RuntimeException('root cause');
        $exception = new \LogicException('boom', 7, $previous);

        (new FileLogger($this->dir, 'test'))->error('Failed', ['exception' => $exception]);

        $contents = $this->readLogFile('test');
        self::assertStringContainsString(
            '  exception: LogicException(7): boom at ' . __FILE__ . ':' . $exception->getLine(),
            $contents,
        );
        self::assertStringContainsString('  #0 ', $contents);
        self::assertStringContainsString('  previous: RuntimeException(0): root cause at ' . __FILE__, $contents);
    }

    public function test_the_exception_array_of_the_error_handlers_is_written(): void
    {
        (new FileLogger($this->dir, 'test'))->error('Unhandled exception: {msg}', [
            'msg' => 'boom',
            'exception' => ['type' => 'DomainException', 'code' => 3, 'file' => '/app/x.php', 'line' => 12, 'trace' => "#0 /app/y.php(4): f()\n#1 {main}"],
        ]);

        $lines = explode("\n", rtrim($this->readLogFile('test'), "\n"));
        self::assertCount(4, $lines);
        self::assertSame('  exception: DomainException(3) at /app/x.php:12', $lines[1]);
        self::assertSame('  #0 /app/y.php(4): f()', $lines[2]);
        self::assertSame('  #1 {main}', $lines[3]);
    }

    public function test_line_breaks_in_logged_values_cannot_forge_an_entry(): void
    {
        (new FileLogger($this->dir, 'test'))->warning('Login failed for {user}', [
            'user' => "bob\n[2026-12-19 12:00:01] app.INFO: forged\r\x07",
        ]);

        $lines = explode("\n", rtrim($this->readLogFile('test'), "\n"));
        self::assertCount(1, $lines);
        self::assertStringContainsString('bob\n[2026-12-19 12:00:01] app.INFO: forged\r\x07', $lines[0]);
    }

    public function test_secret_looking_context_keys_are_redacted_at_any_depth(): void
    {
        (new FileLogger($this->dir, 'test'))->info('Signed in {user}', [
            'user' => 'bob',
            'password' => 'hunter2',
            'nested' => ['api_key' => 'k-123', 'Authorization' => 'Bearer abc', 'kept' => 'visible'],
        ]);

        $contents = $this->readLogFile('test');
        self::assertStringContainsString('[redacted]', $contents);
        self::assertStringContainsString('visible', $contents);
        foreach (['hunter2', 'k-123', 'Bearer abc'] as $secret) {
            self::assertStringNotContainsString($secret, $contents);
        }
    }

    public function test_an_unwritable_directory_falls_back_to_the_php_error_log(): void
    {
        if (PHP_OS_FAMILY === 'Windows' || (function_exists('posix_geteuid') && posix_geteuid() === 0)) {
            self::markTestSkipped('Directory permissions do not stop this user from writing.');
        }
        $errorLog = (string) tempnam(sys_get_temp_dir(), 'spider-error-log-');
        $this->previousErrorLog = (string) ini_get('error_log');
        ini_set('error_log', $errorLog);
        $logger = new FileLogger($this->dir, 'test');
        chmod($this->dir, 0555);

        $logger->error('first');
        $logger->error('second');

        $fallback = (string) file_get_contents($errorLog);
        @unlink($errorLog);
        self::assertSame(1, substr_count($fallback, 'FileLogger cannot write to ' . $this->dir . '; using the PHP error log'));
        self::assertStringContainsString('test.ERROR: first', $fallback);
        self::assertStringContainsString('test.ERROR: second', $fallback);
    }

    public function test_new_files_and_directories_are_not_world_readable(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Windows does not use POSIX permission bits.');
        }
        $previousUmask = umask(022);
        try {
            (new FileLogger($this->dir, 'test'))->info('x');
        } finally {
            umask($previousUmask);
        }

        clearstatcache();
        self::assertSame(0770, fileperms($this->dir) & 0777);
        $files = glob($this->dir . DIRECTORY_SEPARATOR . 'test-*.log') ?: [];
        self::assertCount(1, $files);
        self::assertSame(0660, fileperms($files[0]) & 0777);
    }

    private function readLogFile(string $channel): string
    {
        $files = glob($this->dir . DIRECTORY_SEPARATOR . $channel . '-*.log') ?: [];
        self::assertNotEmpty($files, 'Expected a log file to have been written.');
        return (string)file_get_contents($files[0]);
    }
}
