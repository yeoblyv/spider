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

## Methods

### `__construct(string $webhookUrl, float $timeoutSeconds): mixed` {#webhookalertnotifier-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$webhookUrl` | `string` |  |
| `$timeoutSeconds` | `float` |  |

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

