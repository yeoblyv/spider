---
id: api.redisthrottlestore
title: RedisThrottleStore
slug: /api/redisthrottlestore
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisThrottleStore**

# RedisThrottleStore

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Security\Auth\Throttle\RedisThrottleStore`

A shared login-throttle store across servers, the Redis counterpart to
{@see DatabaseThrottleStore} (roadmap section 5's swappable backend requirement).
Attempts are counted with INCR on '<prefix><key>:attempts', so parallel
failures are all counted. The last attempt time is stored separately in
'<prefix><key>:last' and is last-writer-wins. State written by earlier
versions in a single hash is ignored and removed by clear().

## Methods

### `__construct(Spider\Redis\RedisClientInterface $redis, string $prefix): mixed` {#redisthrottlestore-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$redis` | `Spider\Redis\RedisClientInterface` |  |
| `$prefix` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `get(string $key): ?Spider\Security\Auth\Throttle\ThrottleState` {#redisthrottlestore-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?Spider\Security\Auth\Throttle\ThrottleState`
**Since** 1.0.0

### `increment(string $key, DateTimeImmutable $when): Spider\Security\Auth\Throttle\ThrottleState` {#redisthrottlestore-increment}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$when` | `DateTimeImmutable` |  |

**Returns** `Spider\Security\Auth\Throttle\ThrottleState`
**Since** 1.0.0

### `clear(string $key): void` {#redisthrottlestore-clear}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `prune(DateTimeImmutable $before): int` {#redisthrottlestore-prune}

Returns 0 without touching Redis: the store keeps no index of its keys to scan. Its keys have no expiry either, so state stays until clear() removes it.

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int`
**Since** 1.0.0

