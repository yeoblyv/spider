---
id: api.configinterface
title: ConfigInterface
slug: /api/configinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ConfigInterface**

# ConfigInterface

*Interface* · `Spider\Config\ConfigInterface`

Read access to application configuration values.

## Methods

### `get(string $key): mixed` {#configinterface-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When the key is not defined.
**Since** 1.0.0

### `has(string $key): bool` {#configinterface-has}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

