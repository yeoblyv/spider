---
id: api.alertnotifierinterface
title: AlertNotifierInterface
slug: /api/alertnotifierinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AlertNotifierInterface**

# AlertNotifierInterface

*Interface* · `Spider\Observability\Alerting\AlertNotifierInterface`

The alerting hooks security-and-api-spec.md §II.7 asks the audit log to
provide: a way for a genuinely security-relevant event (refresh-token
reuse, a throttle lockout, …) to reach a human outside the log file
itself. Kept separate from {@see \Spider\Observability\ErrorReporting\ErrorReporterInterface} —
that interface is for unexpected application errors, this one is for
events that are working exactly as designed but still need eyes on them.

## Methods

### `alert(string $title, Spider\Observability\Alerting\AlertSeverity $severity, array $context): void` {#alertnotifierinterface-alert}

Alerts leave the system (chat, paging), so neither the title nor the context may contain login ids, IP addresses, secrets or token plaintext. Use internal ids instead; the audit log holds the details.

| Parameter | Type | Description |
|---|---|---|
| `$title` | `string` | A short, human-readable summary — becomes the notification's headline. |
| `$severity` | `Spider\Observability\Alerting\AlertSeverity` |  |
| `$context` | `array` | Structured detail. Never a secret, token plaintext, or raw PII — the same scrubbing discipline as the audit log (§II.7). |

**Returns** `void`
**Since** 1.0.0

