<?php

declare(strict_types=1);

namespace Spider\Observability\Tracing;

/**
 * Sends a finished span somewhere. Implementations must never throw —
 * exporting is a side effect of the request, not part of its own success or
 * failure, so a failed export is a place to log, not to propagate.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
interface SpanExporterInterface
{
    public function export(Span $span): void;
}
