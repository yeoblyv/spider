<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Tracing;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Tracing\OtlpHttpSpanExporter;
use Spider\Observability\Tracing\Span;
use Tests\Fixtures\Log\InMemoryLogger;

final class OtlpHttpSpanExporterTest extends TestCase
{
    public function test_export_never_throws_when_the_collector_is_unreachable(): void
    {
        $span = new Span('trace-1', 'span-1', null, 'GET /widgets', new \DateTimeImmutable());
        $span->end(new \DateTimeImmutable('+1 second'));

        $exporter = new OtlpHttpSpanExporter('http://127.0.0.1:1/v1/traces', timeoutSeconds: 1);
        $exporter->export($span);

        $this->addToAssertionCount(1);
    }

    public function test_a_failed_export_logs_a_warning_when_a_logger_is_supplied(): void
    {
        $span = new Span('trace-1', 'span-1', null, 'GET /widgets', new \DateTimeImmutable());
        $span->end(new \DateTimeImmutable('+1 second'));
        $logger = new InMemoryLogger();

        (new OtlpHttpSpanExporter('http://127.0.0.1:1/v1/traces', log: $logger, timeoutSeconds: 1))->export($span);

        self::assertNotNull($logger->last());
        self::assertSame('warning', $logger->last()['level']);
    }
}
