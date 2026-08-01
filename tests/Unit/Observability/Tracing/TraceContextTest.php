<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Tracing;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Tracing\TraceContext;

final class TraceContextTest extends TestCase
{
    public function test_generate_produces_a_valid_sampled_context(): void
    {
        $context = TraceContext::generate();

        self::assertSame(32, strlen($context->traceId));
        self::assertSame(16, strlen($context->spanId));
        self::assertTrue($context->sampled);
    }

    public function test_to_header_round_trips_through_parse(): void
    {
        $context = TraceContext::generate();

        $parsed = TraceContext::parse($context->toHeader());

        self::assertNotNull($parsed);
        self::assertSame($context->traceId, $parsed->traceId);
        self::assertSame($context->spanId, $parsed->spanId);
        self::assertSame($context->sampled, $parsed->sampled);
    }

    public function test_parse_reads_the_sampled_flag(): void
    {
        $unsampled = TraceContext::parse('00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-00');
        $sampled = TraceContext::parse('00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01');

        self::assertNotNull($unsampled);
        self::assertNotNull($sampled);
        self::assertFalse($unsampled->sampled);
        self::assertTrue($sampled->sampled);
    }

    public function test_parse_returns_null_for_a_missing_header(): void
    {
        self::assertNull(TraceContext::parse(null));
    }

    public function test_parse_returns_null_for_a_malformed_header(): void
    {
        self::assertNull(TraceContext::parse('not-a-traceparent'));
    }

    public function test_parse_rejects_the_all_zero_trace_id(): void
    {
        self::assertNull(TraceContext::parse('00-00000000000000000000000000000000-00f067aa0ba902b7-01'));
    }

    public function test_parse_rejects_the_all_zero_span_id(): void
    {
        self::assertNull(TraceContext::parse('00-4bf92f3577b34da6a3ce929d0e0e4736-0000000000000000-01'));
    }

    public function test_child_keeps_the_trace_id_but_gets_a_new_span_id(): void
    {
        $root = TraceContext::generate();

        $child = $root->child();

        self::assertSame($root->traceId, $child->traceId);
        self::assertNotSame($root->spanId, $child->spanId);
    }
}
