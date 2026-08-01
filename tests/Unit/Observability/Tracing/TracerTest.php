<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Tracing;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Tracing\TraceContext;
use Spider\Observability\Tracing\Tracer;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Observability\Tracing\InMemorySpanExporter;

final class TracerTest extends TestCase
{
    public function test_a_started_span_carries_the_contexts_trace_and_span_id(): void
    {
        $tracer = new Tracer(new FixedClock(), new InMemorySpanExporter());
        $context = TraceContext::generate();

        $span = $tracer->startSpan('GET /widgets', $context);

        self::assertSame($context->traceId, $span->traceId);
        self::assertSame($context->spanId, $span->spanId);
        self::assertNull($span->parentSpanId);
    }

    public function test_a_child_span_references_its_parent(): void
    {
        $tracer = new Tracer(new FixedClock(), new InMemorySpanExporter());
        $rootContext = TraceContext::generate();
        $parent = $tracer->startSpan('GET /widgets', $rootContext);

        $child = $tracer->startChildSpan('db.query', $rootContext->child(), $parent);

        self::assertSame($parent->traceId, $child->traceId);
        self::assertSame($parent->spanId, $child->parentSpanId);
        self::assertNotSame($parent->spanId, $child->spanId);
    }

    public function test_ending_a_span_exports_it(): void
    {
        $exporter = new InMemorySpanExporter();
        $tracer = new Tracer(new FixedClock(), $exporter);
        $span = $tracer->startSpan('GET /widgets', TraceContext::generate());

        $tracer->endSpan($span);

        self::assertSame([$span], $exporter->exported());
        self::assertNotNull($span->endedAt());
    }
}
