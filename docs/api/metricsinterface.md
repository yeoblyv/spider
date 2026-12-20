---
id: api.metricsinterface
title: MetricsInterface
slug: /api/metricsinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **MetricsInterface**

# MetricsInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Observability\Metrics\MetricsInterface`

Counters, gauges, and histograms (roadmap §6). {@see InMemoryMetrics} is
process-scoped — under PHP-FPM's shared-nothing model (ADR-0001) it only
reflects the current request, since nothing here persists between them.
A deployment needing real cross-request aggregation implements this
interface against a shared store (APCu on one host, Redis across many);
neither ships here, since neither extension is a guaranteed-available
dependency of this framework.

## Methods

### `increment(string $name, float $by, array $labels): void` {#metricsinterface-increment}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$by` | `float` |  |
| `$labels` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `gauge(string $name, float $value, array $labels): void` {#metricsinterface-gauge}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `float` |  |
| `$labels` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `observe(string $name, float $value, array $labels): void` {#metricsinterface-observe}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `float` |  |
| `$labels` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `samples(): array` {#metricsinterface-samples}

**Returns** `list<MetricSample>` — Every recorded sample, for an exporter to render.
**Since** 1.0.0

