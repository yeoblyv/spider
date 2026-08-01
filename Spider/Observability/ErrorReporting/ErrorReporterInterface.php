<?php

declare(strict_types=1);

namespace Spider\Observability\ErrorReporting;

/**
 * Reports an unexpected error somewhere other than the application log —
 * an external error-tracking service (Sentry and similar), an alert
 * channel, or nothing at all (roadmap §6, a SHOULD). Spider ships no
 * concrete integration with a specific service; an application implements
 * this once against whichever one it uses.
 */
interface ErrorReporterInterface
{
    /** @param array<string, mixed> $context */
    public function report(\Throwable $e, array $context = []): void;
}
