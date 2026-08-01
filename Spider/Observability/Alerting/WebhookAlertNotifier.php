<?php

declare(strict_types=1);

namespace Spider\Observability\Alerting;

/**
 * POSTs a Slack-compatible JSON payload (`{"text": "..."}`, understood by
 * Slack, Mattermost, and most webhook-based chat-ops integrations) to a
 * single configured URL — no vendor SDK, over PHP's own stream wrapper,
 * the same "no heavy dependency for what a raw transport can do" pattern
 * used for {@see \Spider\Mail\Smtp\StreamSmtpConnection} and
 * {@see \Spider\Filesystem\Http\StreamHttpClient}.
 */
final class WebhookAlertNotifier implements AlertNotifierInterface
{
    public function __construct(
        private readonly string $webhookUrl,
        private readonly float $timeoutSeconds = 5.0,
    ) {
    }

    public function alert(string $title, AlertSeverity $severity, array $context = []): void
    {
        $payload = json_encode([
            'text' => "[{$severity->name}] {$title}",
            'context' => $context,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        // A failed delivery is swallowed, not thrown: the security-relevant
        // event this alert describes (a revocation, a lockout) has already
        // happened regardless of whether the notification itself got
        // through, and alerting must never be the reason a request fails.
        @file_get_contents($this->webhookUrl, false, stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]));
    }
}
