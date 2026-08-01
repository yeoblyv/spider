---
id: api.nativesession
title: NativeSession
slug: /api/nativesession
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **NativeSession**

# NativeSession

*Class* · `Spider\Http\Session\NativeSession`

The one place Spider touches PHP's native session mechanism ($_SESSION,
session_*()) — every consumer (e.g. SessionGuard) depends on
SessionInterface instead, the same seam pattern used for the request
(ServerRequestFactory::fromGlobals()) and formerly applied to Nonce/DB
(closes the same class of issue as audit finding F-07).
$handler, when given, replaces PHP's default file-based session storage
with a shared store (e.g. {@see \Spider\Session\RedisSessionHandler}) — the
"session" entry in roadmap §5's swappable-backend requirement, since the
default file handler only works on a single server without a shared
filesystem.

## Methods

### `__construct(?SessionHandlerInterface $handler): mixed` {#nativesession-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$handler` | `?SessionHandlerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `start(): void` {#nativesession-start}

**Returns** `void`
**Since** 1.0.0

### `get(string $key, mixed $default): mixed` {#nativesession-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$default` | `mixed` |  |

**Returns** `mixed`
**Since** 1.0.0

### `set(string $key, mixed $value): void` {#nativesession-set}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `mixed` |  |

**Returns** `void`
**Since** 1.0.0

### `remove(string $key): void` {#nativesession-remove}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `has(string $key): bool` {#nativesession-has}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `regenerate(bool $deleteOldSession): void` {#nativesession-regenerate}

| Parameter | Type | Description |
|---|---|---|
| `$deleteOldSession` | `bool` |  |

**Returns** `void`
**Since** 1.0.0

### `destroy(): void` {#nativesession-destroy}

**Returns** `void`
**Since** 1.0.0

