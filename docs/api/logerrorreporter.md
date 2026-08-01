---
id: api.logerrorreporter
title: LogErrorReporter
slug: /api/logerrorreporter
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **LogErrorReporter**

# LogErrorReporter

*Class* · `Spider\Observability\ErrorReporting\LogErrorReporter`

Reports via the application's own logger at CRITICAL — distinct from the ERROR level ordinary unhandled-exception logging already uses, so a reported error is easy to alert on even without a dedicated error-tracking service.

## Methods

### `__construct(Psr\Log\LoggerInterface $log): mixed` {#logerrorreporter-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$log` | `Psr\Log\LoggerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `report(Throwable $e, array $context): void` {#logerrorreporter-report}

| Parameter | Type | Description |
|---|---|---|
| `$e` | `Throwable` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

