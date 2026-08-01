---
id: api.errorreporterinterface
title: ErrorReporterInterface
slug: /api/errorreporterinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ErrorReporterInterface**

# ErrorReporterInterface

*Interface* · `Spider\Observability\ErrorReporting\ErrorReporterInterface`

Reports an unexpected error somewhere other than the application log —
an external error-tracking service (Sentry and similar), an alert
channel, or nothing at all (roadmap §6, a SHOULD). Spider ships no
concrete integration with a specific service; an application implements
this once against whichever one it uses.

## Methods

### `report(Throwable $e, array $context): void` {#errorreporterinterface-report}

| Parameter | Type | Description |
|---|---|---|
| `$e` | `Throwable` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

