<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\ErrorReporting;

use PHPUnit\Framework\TestCase;
use Spider\Log\FileLogger;
use Spider\Observability\ErrorReporting\LogErrorReporter;
use Tests\Fixtures\Log\InMemoryLogger;

final class LogErrorReporterTest extends TestCase
{
    public function test_it_logs_at_critical(): void
    {
        $logger = new InMemoryLogger();

        (new LogErrorReporter($logger))->report(new \RuntimeException('boom'));

        self::assertSame('critical', $logger->last()['level']);
    }

    public function test_extra_context_is_merged_in(): void
    {
        $logger = new InMemoryLogger();

        (new LogErrorReporter($logger))->report(new \RuntimeException('boom'), ['request_path' => '/widgets']);

        self::assertSame('/widgets', $logger->last()['context']['request_path']);
    }

    public function test_the_trace_reaches_a_file_log(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-reporter-' . bin2hex(random_bytes(6));
        $exception = new \LogicException('boom');

        (new LogErrorReporter(new FileLogger($dir, 'app')))->report($exception);

        $files = glob($dir . DIRECTORY_SEPARATOR . 'app-*.log') ?: [];
        $contents = (string) file_get_contents($files[0] ?? '');
        foreach ($files as $file) {
            unlink($file);
        }
        @rmdir($dir);
        self::assertStringContainsString('LogicException', $contents);
        self::assertStringContainsString(__FILE__ . ':' . $exception->getLine(), $contents);
        self::assertStringContainsString('  #0 ', $contents);
    }
}
