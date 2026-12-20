---
id: api.tracer
title: Tracer
slug: /api/tracer
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **Tracer**

# Tracer

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Tracing\Tracer`

Starts and ends spans, stamping them with the clock and handing each
finished span to the exporter.

## Methods

### `__construct(Psr\Clock\ClockInterface $clock, Spider\Observability\Tracing\SpanExporterInterface $exporter): mixed` {#tracer-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$exporter` | `Spider\Observability\Tracing\SpanExporterInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `startSpan(string $name, Spider\Observability\Tracing\TraceContext $context): Spider\Observability\Tracing\Span` {#tracer-startspan}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$context` | `Spider\Observability\Tracing\TraceContext` |  |

**Returns** `Spider\Observability\Tracing\Span`
**Since** 1.0.0

### `startChildSpan(string $name, Spider\Observability\Tracing\TraceContext $context, Spider\Observability\Tracing\Span $parent): Spider\Observability\Tracing\Span` {#tracer-startchildspan}

A child span nested under $parent within the same trace.

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$context` | `Spider\Observability\Tracing\TraceContext` |  |
| `$parent` | `Spider\Observability\Tracing\Span` |  |

**Returns** `Spider\Observability\Tracing\Span`
**Since** 1.0.0

### `endSpan(Spider\Observability\Tracing\Span $span): void` {#tracer-endspan}

| Parameter | Type | Description |
|---|---|---|
| `$span` | `Spider\Observability\Tracing\Span` |  |

**Returns** `void`
**Since** 1.0.0

