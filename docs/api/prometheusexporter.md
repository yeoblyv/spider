---
id: api.prometheusexporter
title: PrometheusExporter
slug: /api/prometheusexporter
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PrometheusExporter**

# PrometheusExporter

*Class* · `Spider\Observability\Metrics\PrometheusExporter`

Renders a MetricsInterface snapshot as the Prometheus text exposition format, for a scrape endpoint an application wires up.

## Methods

### `export(Spider\Observability\Metrics\MetricsInterface $metrics): string` {#prometheusexporter-export}

| Parameter | Type | Description |
|---|---|---|
| `$metrics` | `Spider\Observability\Metrics\MetricsInterface` |  |

**Returns** `string`
**Since** 1.0.0

