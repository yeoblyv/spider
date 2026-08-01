<?php

declare(strict_types=1);

namespace Tests\Fixtures\Observability\Alerting;

use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\AlertSeverity;

/** Records every alert() call instead of sending it, per docs/testing.md §4. */
final class SpyAlertNotifier implements AlertNotifierInterface
{
    /** @var list<array{title: string, severity: AlertSeverity, context: array<string, mixed>}> */
    private array $alerts = [];

    public function alert(string $title, AlertSeverity $severity, array $context = []): void
    {
        $this->alerts[] = ['title' => $title, 'severity' => $severity, 'context' => $context];
    }

    /** @return list<array{title: string, severity: AlertSeverity, context: array<string, mixed>}> */
    public function alerts(): array
    {
        return $this->alerts;
    }
}
