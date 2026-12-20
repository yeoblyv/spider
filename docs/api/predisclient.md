---
id: api.predisclient
title: PredisClient
slug: /api/predisclient
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **PredisClient**

# PredisClient

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Redis\PredisClient`

Adapts predis/predis (a pure-PHP client — no ext-redis required) to
{@see RedisClientInterface}. Predis dispatches Redis commands via `__call()`
rather than declaring them on its own interface, so this class exists as
the one place that indirection is resolved into explicit, typed methods
the rest of Spider depends on instead of Predis directly.

## Methods

### `__construct(Predis\ClientInterface $client): mixed` {#predisclient-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$client` | `Predis\ClientInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `get(string $key): ?string` {#predisclient-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

### `set(string $key, string $value): void` {#predisclient-set}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `setex(string $key, int $seconds, string $value): void` {#predisclient-setex}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$seconds` | `int` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `del(string $keys): int` {#predisclient-del}

| Parameter | Type | Description |
|---|---|---|
| `$keys` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `exists(string $key): bool` {#predisclient-exists}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `incr(string $key): int` {#predisclient-incr}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `expire(string $key, int $seconds): void` {#predisclient-expire}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$seconds` | `int` |  |

**Returns** `void`
**Since** 1.0.0

### `ttl(string $key): int` {#predisclient-ttl}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `rpush(string $key, string $value): void` {#predisclient-rpush}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `lpop(string $key): ?string` {#predisclient-lpop}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

### `hset(string $key, string $field, string $value): void` {#predisclient-hset}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$field` | `string` |  |
| `$value` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `hget(string $key, string $field): ?string` {#predisclient-hget}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$field` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

### `hdel(string $key, string $field): void` {#predisclient-hdel}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$field` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `zadd(string $key, float $score, string $member): void` {#predisclient-zadd}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$score` | `float` |  |
| `$member` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `zrem(string $key, string $member): void` {#predisclient-zrem}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$member` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `zrangebyscore(string $key, float $min, float $max): array` {#predisclient-zrangebyscore}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$min` | `float` |  |
| `$max` | `float` |  |

**Returns** `array`
**Since** 1.0.0

### `keys(string $pattern): array` {#predisclient-keys}

| Parameter | Type | Description |
|---|---|---|
| `$pattern` | `string` |  |

**Returns** `array`
**Since** 1.0.0

