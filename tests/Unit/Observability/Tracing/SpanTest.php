<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Tracing;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Tracing\Span;

final class SpanTest extends TestCase
{
    public function test_duration_is_null_before_the_span_ends(): void
    {
        $span = new Span('trace', 'span', null, 'op', new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));

        self::assertNull($span->durationSeconds());
    }

    public function test_duration_reflects_the_elapsed_time(): void
    {
        $start = new \DateTimeImmutable('2026-01-01T00:00:00.000000+00:00');
        $span = new Span('trace', 'span', null, 'op', $start);

        $span->end($start->modify('+250000 microseconds'));

        self::assertEqualsWithDelta(0.25, $span->durationSeconds(), 0.001);
    }

    public function test_attributes_are_stored_and_retrievable(): void
    {
        $span = new Span('trace', 'span', null, 'op', new \DateTimeImmutable());

        $span->setAttribute('http.method', 'GET');
        $span->setAttribute('http.status_code', 200);

        self::assertSame(['http.method' => 'GET', 'http.status_code' => 200], $span->attributes());
    }
}
