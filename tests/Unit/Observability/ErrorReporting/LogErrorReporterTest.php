<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\ErrorReporting;

use PHPUnit\Framework\TestCase;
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
}
