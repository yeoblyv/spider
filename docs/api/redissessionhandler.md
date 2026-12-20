---
id: api.redissessionhandler
title: RedisSessionHandler
slug: /api/redissessionhandler
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisSessionHandler**

# RedisSessionHandler

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Http\Session\RedisSessionHandler`

A shared, Redis-backed session store for PHP's native session mechanism,
registered via {@see NativeSession}'s constructor — replaces the default
per-server file handler so sessions survive load-balanced requests across
multiple web servers (roadmap §5's swappable session backend).

## Methods

### `__construct(Spider\Redis\RedisClientInterface $redis, int $ttlSeconds, string $prefix): mixed` {#redissessionhandler-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$redis` | `Spider\Redis\RedisClientInterface` |  |
| `$ttlSeconds` | `int` |  |
| `$prefix` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `open(string $path, string $name): bool` {#redissessionhandler-open}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |
| `$name` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `close(): bool` {#redissessionhandler-close}

**Returns** `bool`
**Since** 1.0.0

### `read(string $id): string` {#redissessionhandler-read}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `write(string $id, string $data): bool` {#redissessionhandler-write}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$data` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `destroy(string $id): bool` {#redissessionhandler-destroy}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `gc(int $max_lifetime): int` {#redissessionhandler-gc}

Nothing to sweep: setex() already lets Redis expire each session key on its own schedule, unlike PHP's default file handler.

| Parameter | Type | Description |
|---|---|---|
| `$max_lifetime` | `int` |  |

**Returns** `int`
**Since** 1.0.0

### `validateId(string $id): bool` {#redissessionhandler-validateid}

Strict session mode asks this before using an id: only ids with stored data are accepted.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `updateTimestamp(string $id, string $data): bool` {#redissessionhandler-updatetimestamp}

Called instead of write() when the data did not change: keeps the session alive.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$data` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

