---
id: api.webhookalertnotifier
title: WebhookAlertNotifier
slug: /api/webhookalertnotifier
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **WebhookAlertNotifier**

# WebhookAlertNotifier

*Class* · `Spider\Observability\Alerting\WebhookAlertNotifier`

POSTs a Slack-compatible JSON payload (`{"text": "..."}`, understood by
Slack, Mattermost, and most webhook-based chat-ops integrations) to a
single configured URL — no vendor SDK, over PHP's own stream wrapper,
the same "no heavy dependency for what a raw transport can do" pattern
used for {@see \Spider\Mail\Smtp\StreamSmtpConnection} and
{@see \Spider\Filesystem\Http\StreamHttpClient}.
`&`, `<` and `>` in the text and in string context values are escaped as
HTML entities, which Slack-style chat markup requires, so an alert can
never smuggle in a mention such as `<!channel>` or a link.

## Methods

### `__construct(string $webhookUrl, float $timeoutSeconds, ?Closure $transport): mixed` {#webhookalertnotifier-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$webhookUrl` | `string` | The webhook endpoint; Slack-style URLs embed a secret token. |
| `$timeoutSeconds` | `float` |  |
| `$transport` | `?Closure` | Sends (url, JSON payload); defaults to an HTTP POST. |

**Returns** `mixed`
**Since** 1.0.0

### `alert(string $title, Spider\Observability\Alerting\AlertSeverity $severity, array $context): void` {#webhookalertnotifier-alert}

| Parameter | Type | Description |
|---|---|---|
| `$title` | `string` |  |
| `$severity` | `Spider\Observability\Alerting\AlertSeverity` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

