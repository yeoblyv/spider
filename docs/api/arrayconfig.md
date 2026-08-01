---
id: api.arrayconfig
title: ArrayConfig
slug: /api/arrayconfig
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ArrayConfig**

# ArrayConfig

*Class* · `Spider\Config\ArrayConfig`

A ConfigInterface backed by an already-merged, plain array — what ConfigCache::load() returns, and directly usable on its own too (e.g. in tests).

## Methods

### `__construct(array $settings): mixed` {#arrayconfig-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$settings` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

### `get(string $key): mixed` {#arrayconfig-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(string $key): bool` {#arrayconfig-has}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

