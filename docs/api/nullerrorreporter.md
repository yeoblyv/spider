---
id: api.nullerrorreporter
title: NullErrorReporter
slug: /api/nullerrorreporter
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **NullErrorReporter**

# NullErrorReporter

*Class* · `Spider\Observability\ErrorReporting\NullErrorReporter`

The default: does nothing. Safe until an application wires a real reporter.

## Methods

### `report(Throwable $e, array $context): void` {#nullerrorreporter-report}

| Parameter | Type | Description |
|---|---|---|
| `$e` | `Throwable` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

