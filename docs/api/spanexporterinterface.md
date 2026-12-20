---
id: api.spanexporterinterface
title: SpanExporterInterface
slug: /api/spanexporterinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **SpanExporterInterface**

# SpanExporterInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Observability\Tracing\SpanExporterInterface`

Sends a finished span somewhere. Implementations must never throw —
exporting is a side effect of the request, not part of its own success or
failure, so a failed export is a place to log, not to propagate.

## Methods

### `export(Spider\Observability\Tracing\Span $span): void` {#spanexporterinterface-export}

| Parameter | Type | Description |
|---|---|---|
| `$span` | `Spider\Observability\Tracing\Span` |  |

**Returns** `void`
**Since** 1.0.0

