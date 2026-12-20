---
id: api.inmemorymetrics
title: InMemoryMetrics
slug: /api/inmemorymetrics
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **InMemoryMetrics**

# InMemoryMetrics

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Metrics\InMemoryMetrics`

Process-scoped implementation of {@see MetricsInterface}. observe()
simplifies "histogram" to a sum + count per name/label combination
(rendered as `_sum`/`_count` samples) rather than fixed buckets — enough
to compute an average, not a distribution; a real histogram needs bucket
boundaries a specific deployment would choose, which this generic
implementation has no basis for guessing.

## Methods

### `increment(string $name, float $by, array $labels): void` {#inmemorymetrics-increment}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$by` | `float` |  |
| `$labels` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `gauge(string $name, float $value, array $labels): void` {#inmemorymetrics-gauge}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `float` |  |
| `$labels` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `observe(string $name, float $value, array $labels): void` {#inmemorymetrics-observe}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `float` |  |
| `$labels` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `samples(): array` {#inmemorymetrics-samples}

**Returns** `array`
**Since** 1.0.0

