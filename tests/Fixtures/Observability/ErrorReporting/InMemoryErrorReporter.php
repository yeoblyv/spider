<?php

declare(strict_types=1);

namespace Tests\Fixtures\Observability\ErrorReporting;

use Spider\Observability\ErrorReporting\ErrorReporterInterface;

/** Records every reported error for assertions, per docs/testing.md §4. */
final class InMemoryErrorReporter implements ErrorReporterInterface
{
    /** @var list<array{exception: \Throwable, context: array<string, mixed>}> */
    private array $reports = [];

    public function report(\Throwable $e, array $context = []): void
    {
        $this->reports[] = ['exception' => $e, 'context' => $context];
    }

    /** @return list<array{exception: \Throwable, context: array<string, mixed>}> */
    public function reports(): array
    {
        return $this->reports;
    }
}
