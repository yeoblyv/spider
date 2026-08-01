---
id: api.abstractcache
title: AbstractCache
slug: /api/abstractcache
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AbstractCache**

# AbstractCache

*Abstract class* · `Spider\Cache\AbstractCache`

PSR-16 key validation and the getMultiple()/setMultiple()/deleteMultiple()
default implementations built on get()/set()/delete(), shared by every
backend so a concrete cache only has to implement the four primitives.

## Methods

### `get(string $key, mixed $default): mixed` {#abstractcache-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$default` | `mixed` |  |

**Returns** `mixed`
**Since** 1.0.0

### `set(string $key, mixed $value, DateInterval|int|null $ttl): bool` {#abstractcache-set}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `mixed` |  |
| `$ttl` | `DateInterval|int|null` |  |

**Returns** `bool`
**Since** 1.0.0

### `delete(string $key): bool` {#abstractcache-delete}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `clear(): bool` {#abstractcache-clear}

**Returns** `bool`
**Since** 1.0.0

### `getMultiple(iterable $keys, mixed $default): iterable` {#abstractcache-getmultiple}

| Parameter | Type | Description |
|---|---|---|
| `$keys` | `iterable` |  |
| `$default` | `mixed` |  |

**Returns** `iterable<string, mixed>`
**Since** 1.0.0

### `setMultiple(iterable $values, DateInterval|int|null $ttl): bool` {#abstractcache-setmultiple}

| Parameter | Type | Description |
|---|---|---|
| `$values` | `iterable` |  |
| `$ttl` | `DateInterval|int|null` |  |

**Returns** `bool`
**Since** 1.0.0

### `deleteMultiple(iterable $keys): bool` {#abstractcache-deletemultiple}

| Parameter | Type | Description |
|---|---|---|
| `$keys` | `iterable` |  |

**Returns** `bool`
**Since** 1.0.0

### `has(string $key): bool` {#abstractcache-has}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

