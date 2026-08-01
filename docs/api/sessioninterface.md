---
id: api.sessioninterface
title: SessionInterface
slug: /api/sessioninterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SessionInterface**

# SessionInterface

*Interface* · `Spider\Http\Session\SessionInterface`

## Methods

### `start(): void` {#sessioninterface-start}

**Returns** `void`
**Since** 1.0.0

### `get(string $key, mixed $default): mixed` {#sessioninterface-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$default` | `mixed` |  |

**Returns** `mixed`
**Since** 1.0.0

### `set(string $key, mixed $value): void` {#sessioninterface-set}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `mixed` |  |

**Returns** `void`
**Since** 1.0.0

### `remove(string $key): void` {#sessioninterface-remove}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `has(string $key): bool` {#sessioninterface-has}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `regenerate(bool $deleteOldSession): void` {#sessioninterface-regenerate}

Rotates the session ID in place, without losing its data — fixation prevention and post-privilege-change rotation.

| Parameter | Type | Description |
|---|---|---|
| `$deleteOldSession` | `bool` |  |

**Returns** `void`
**Since** 1.0.0

### `destroy(): void` {#sessioninterface-destroy}

Clears session data and destroys the underlying store.

**Returns** `void`
**Since** 1.0.0

