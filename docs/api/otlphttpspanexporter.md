---
id: api.otlphttpspanexporter
title: OtlpHttpSpanExporter
slug: /api/otlphttpspanexporter
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **OtlpHttpSpanExporter**

# OtlpHttpSpanExporter

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Tracing\OtlpHttpSpanExporter`

POSTs each span as an OTLP/HTTP JSON export request directly to a
collector endpoint — the wire format a real OpenTelemetry collector
accepts, built here without depending on the OpenTelemetry SDK (a
deliberate choice: the SDK pulls in many sub-packages and protobuf/gRPC
for its other exporters, weight this framework's dependency footprint
doesn't need for wire-format interop alone).
Never throws: a collector being unreachable is a reason to log a
warning, not to fail the request that happened to be traced.

## Methods

### `__construct(string $endpoint, string $serviceName, ?Psr\Log\LoggerInterface $log, int $timeoutSeconds): mixed` {#otlphttpspanexporter-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$endpoint` | `string` |  |
| `$serviceName` | `string` |  |
| `$log` | `?Psr\Log\LoggerInterface` |  |
| `$timeoutSeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `export(Spider\Observability\Tracing\Span $span): void` {#otlphttpspanexporter-export}

| Parameter | Type | Description |
|---|---|---|
| `$span` | `Spider\Observability\Tracing\Span` |  |

**Returns** `void`
**Since** 1.0.0

