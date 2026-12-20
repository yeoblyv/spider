---
id: api.metricsample
title: MetricSample
slug: /api/metricsample
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **MetricSample**

# MetricSample

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Metrics\MetricSample`

One recorded value of a metric with its labels, as
{@see MetricsInterface::samples()} returns it.

## Methods

### `__construct(string $name, Spider\Observability\Metrics\MetricType $type, float $value, array $labels): mixed` {#metricsample-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$type` | `Spider\Observability\Metrics\MetricType` |  |
| `$value` | `float` |  |
| `$labels` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

