<?php

declare(strict_types=1);

namespace Spider\Observability\Tracing;

use Psr\Clock\ClockInterface;

/**
 * Starts and ends spans, stamping them with the clock and handing each
 * finished span to the exporter.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class Tracer
{
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly SpanExporterInterface $exporter,
    ) {
    }

    public function startSpan(string $name, TraceContext $context): Span
    {
        return new Span($context->traceId, $context->spanId, null, $name, $this->clock->now());
    }

    /** A child span nested under $parent within the same trace. */
    public function startChildSpan(string $name, TraceContext $context, Span $parent): Span
    {
        return new Span($context->traceId, $context->spanId, $parent->spanId, $name, $this->clock->now());
    }

    public function endSpan(Span $span): void
    {
        $span->end($this->clock->now());
        $this->exporter->export($span);
    }
}
