---
id: api.nullalertnotifier
title: NullAlertNotifier
slug: /api/nullalertnotifier
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **NullAlertNotifier**

# NullAlertNotifier

*Class* · `Spider\Observability\Alerting\NullAlertNotifier`

Discards every alert — the default until a real channel (e.g. {@see WebhookAlertNotifier}) is configured.

## Methods

### `alert(string $title, Spider\Observability\Alerting\AlertSeverity $severity, array $context): void` {#nullalertnotifier-alert}

| Parameter | Type | Description |
|---|---|---|
| `$title` | `string` |  |
| `$severity` | `Spider\Observability\Alerting\AlertSeverity` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

