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
 *
 * `&`, `<` and `>` in the text and in string context values are escaped as
 * HTML entities, which Slack-style chat markup requires, so an alert can
 * never smuggle in a mention such as `<!channel>` or a link.
 */
final class WebhookAlertNotifier implements AlertNotifierInterface
{
    /** @var \Closure(string, string): void */
    private readonly \Closure $transport;

    /**
     * @param string $webhookUrl The webhook endpoint; Slack-style URLs embed a secret token.
     * @param (\Closure(string, string): void)|null $transport Sends (url, JSON payload); defaults to an HTTP POST.
     */
    public function __construct(
        #[\SensitiveParameter] private readonly string $webhookUrl,
        private readonly float $timeoutSeconds = 5.0,
        ?\Closure $transport = null,
    ) {
        $this->transport = $transport ?? $this->post(...);
    }

    public function alert(string $title, AlertSeverity $severity, array $context = []): void
    {
        $payload = json_encode([
            'text' => self::escape("[{$severity->name}] {$title}"),
            'context' => self::escapeValues($context),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        ($this->transport)($this->webhookUrl, $payload);
    }

    private function post(string $url, string $payload): void
    {
        // A failed delivery is swallowed, not thrown: the security-relevant
        // event this alert describes (a revocation, a lockout) has already
        // happened regardless of whether the notification itself got
        // through, and alerting must never be the reason a request fails.
        @file_get_contents($url, false, stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]));
    }

    private static function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private static function escapeValues(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($value)) {
                $values[$key] = self::escape($value);
            } elseif (is_array($value)) {
                $values[$key] = self::escapeValues($value);
            }
        }

        return $values;
    }
}
