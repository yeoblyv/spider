<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Tracing;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Tracing\LogSpanExporter;
use Spider\Observability\Tracing\Span;
use Tests\Fixtures\Log\InMemoryLogger;

final class LogSpanExporterTest extends TestCase
{
    public function test_it_logs_the_span_name_and_identifiers(): void
    {
        $logger = new InMemoryLogger();
        $span = new Span('trace-1', 'span-1', 'parent-1', 'GET /widgets', new \DateTimeImmutable());
        $span->end(new \DateTimeImmutable('+1 second'));

        (new LogSpanExporter($logger))->export($span);

        $record = $logger->last();
        self::assertNotNull($record);
        self::assertSame('trace-1', $record['context']['trace_id']);
        self::assertSame('span-1', $record['context']['span_id']);
        self::assertSame('parent-1', $record['context']['parent_span_id']);
    }
}
