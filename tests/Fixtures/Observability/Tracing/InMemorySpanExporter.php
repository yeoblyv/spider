<?php

declare(strict_types=1);

namespace Tests\Fixtures\Observability\Tracing;

use Spider\Observability\Tracing\Span;
use Spider\Observability\Tracing\SpanExporterInterface;

/** Records every exported span for assertions, per docs/testing.md §4. */
final class InMemorySpanExporter implements SpanExporterInterface
{
    /** @var list<Span> */
    private array $exported = [];

    public function export(Span $span): void
    {
        $this->exported[] = $span;
    }

    /** @return list<Span> */
    public function exported(): array
    {
        return $this->exported;
    }
}
