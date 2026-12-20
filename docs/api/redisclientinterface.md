---
id: api.redisclientinterface
title: RedisClientInterface
slug: /api/redisclientinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisClientInterface**

# RedisClientInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Redis\RedisClientInterface`

The minimal set of Redis commands Spider's own Redis-backed adapters
(cache, session, rate limiting, queue) actually use — not a general Redis
client contract. Kept small and Spider-owned specifically so it can be
faked precisely in tests without depending on a real Redis server or a
specific client library's own interface (see {@see PredisClient}, the
concrete adapter over predis/predis).

## Methods

### `get(string $key): ?string` {#redisclientinterface-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

### `set(string $key, string $value): void` {#redisclientinterface-set}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `setex(string $key, int $seconds, string $value): void` {#redisclientinterface-setex}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$seconds` | `int` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `del(string $keys): int` {#redisclientinterface-del}

| Parameter | Type | Description |
|---|---|---|
| `$keys` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `exists(string $key): bool` {#redisclientinterface-exists}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `incr(string $key): int` {#redisclientinterface-incr}

Atomically increments $key (starting from 0) and returns the new value.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `expire(string $key, int $seconds): void` {#redisclientinterface-expire}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$seconds` | `int` |  |

**Returns** `void`
**Since** 1.0.0

### `ttl(string $key): int` {#redisclientinterface-ttl}

Seconds until $key expires; -1 if it exists with no TTL; -2 if it doesn't exist — matching Redis's own TTL semantics.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `rpush(string $key, string $value): void` {#redisclientinterface-rpush}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `lpop(string $key): ?string` {#redisclientinterface-lpop}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

### `hset(string $key, string $field, string $value): void` {#redisclientinterface-hset}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$field` | `string` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `hget(string $key, string $field): ?string` {#redisclientinterface-hget}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$field` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

### `hdel(string $key, string $field): void` {#redisclientinterface-hdel}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$field` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `zadd(string $key, float $score, string $member): void` {#redisclientinterface-zadd}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$score` | `float` |  |
| `$member` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `zrem(string $key, string $member): void` {#redisclientinterface-zrem}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$member` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `zrangebyscore(string $key, float $min, float $max): array` {#redisclientinterface-zrangebyscore}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$min` | `float` |  |
| `$max` | `float` |  |

**Returns** `list<string>` — Members scored within [$min, $max], ascending.
**Since** 1.0.0

### `keys(string $pattern): array` {#redisclientinterface-keys}

Every key matching $pattern (Redis glob syntax, e.g. "cache:*"). Not a hot-path operation — backed by KEYS, which blocks the server for the duration of the scan on a large keyspace; used here only for the rare, deliberate case of wiping an entire cache/queue namespace at once.

| Parameter | Type | Description |
|---|---|---|
| `$pattern` | `string` |  |

**Returns** `list<string>`
**Since** 1.0.0

