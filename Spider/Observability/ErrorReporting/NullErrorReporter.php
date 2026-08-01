<?php

declare(strict_types=1);

namespace Spider\Observability\ErrorReporting;

/** The default: does nothing. Safe until an application wires a real reporter. */
final class NullErrorReporter implements ErrorReporterInterface
{
    public function report(\Throwable $e, array $context = []): void
    {
    }
}
