<?php

declare(strict_types=1);

namespace Spider\Observability\Alerting;

/** Discards every alert — the default until a real channel (e.g. {@see WebhookAlertNotifier}) is configured. */
final class NullAlertNotifier implements AlertNotifierInterface
{
    public function alert(string $title, AlertSeverity $severity, array $context = []): void
    {
    }
}
