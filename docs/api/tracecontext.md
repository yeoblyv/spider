---
id: api.tracecontext
title: TraceContext
slug: /api/tracecontext
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **TraceContext**

# TraceContext

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Tracing\TraceContext`

A W3C Trace Context (`traceparent` header) value — the wire format
OpenTelemetry itself uses for propagation. Spider generates/parses this
directly rather than depending on the OpenTelemetry SDK, so a downstream
service (or Spider itself, called from one) interoperates with any real
OTel-instrumented system without that dependency.

## Methods

### `__construct(string $traceId, string $spanId, bool $sampled): mixed` {#tracecontext-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$traceId` | `string` |  |
| `$spanId` | `string` |  |
| `$sampled` | `bool` |  |

**Returns** `mixed`
**Since** 1.0.0

### `generate(): Spider\Observability\Tracing\TraceContext` {#tracecontext-generate}

Starts a brand-new trace — no incoming traceparent to continue.

**Returns** `Spider\Observability\Tracing\TraceContext`
**Since** 1.0.0

### `parse(?string $header): ?Spider\Observability\Tracing\TraceContext` {#tracecontext-parse}

| Parameter | Type | Description |
|---|---|---|
| `$header` | `?string` |  |

**Returns** `self|null` — Null when $header is absent, malformed, or carries the reserved all-zero trace/span id.
**Since** 1.0.0

### `toHeader(): string` {#tracecontext-toheader}

**Returns** `string`
**Since** 1.0.0

### `child(): Spider\Observability\Tracing\TraceContext` {#tracecontext-child}

A new child span within the same trace, e.g. for a span nested inside the request's root span.

**Returns** `Spider\Observability\Tracing\TraceContext`
**Since** 1.0.0

