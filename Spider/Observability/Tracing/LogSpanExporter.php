<?php

declare(strict_types=1);

namespace Spider\Observability\Tracing;

use Psr\Log\LoggerInterface;

/**
 * Writes each span as a single structured log line — always available, no network dependency, a reasonable default and a fallback for {@see OtlpHttpSpanExporter}.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class LogSpanExporter implements SpanExporterInterface
{
    public function __construct(private readonly LoggerInterface $log)
    {
    }

    public function export(Span $span): void
    {
        $this->log->info('span {name} ({duration}s)', [
            'name' => $span->name,
            'trace_id' => $span->traceId,
            'span_id' => $span->spanId,
            'parent_span_id' => $span->parentSpanId,
            'duration' => $span->durationSeconds(),
            'attributes' => $span->attributes(),
        ]);
    }
}
