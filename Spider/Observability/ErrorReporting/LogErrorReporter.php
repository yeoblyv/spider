<?php

declare(strict_types=1);

namespace Spider\Observability\ErrorReporting;

use Psr\Log\LoggerInterface;

/** Reports via the application's own logger at CRITICAL — distinct from the ERROR level ordinary unhandled-exception logging already uses, so a reported error is easy to alert on even without a dedicated error-tracking service. */
final class LogErrorReporter implements ErrorReporterInterface
{
    public function __construct(private readonly LoggerInterface $log)
    {
    }

    public function report(\Throwable $e, array $context = []): void
    {
        $this->log->critical('Reported error: {msg}', [
            'msg' => $e->getMessage(),
            'exception' => [
                'type' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ],
        ] + $context);
    }
}
