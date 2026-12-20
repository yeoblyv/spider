---
id: api.logspanexporter
title: LogSpanExporter
slug: /api/logspanexporter
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **LogSpanExporter**

# LogSpanExporter

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Tracing\LogSpanExporter`

Writes each span as a single structured log line — always available, no network dependency, a reasonable default and a fallback for {@see OtlpHttpSpanExporter}.

## Methods

### `__construct(Psr\Log\LoggerInterface $log): mixed` {#logspanexporter-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$log` | `Psr\Log\LoggerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `export(Spider\Observability\Tracing\Span $span): void` {#logspanexporter-export}

| Parameter | Type | Description |
|---|---|---|
| `$span` | `Spider\Observability\Tracing\Span` |  |

**Returns** `void`
**Since** 1.0.0

