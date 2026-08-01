---
id: api.redisthrottlestore
title: RedisThrottleStore
slug: /api/redisthrottlestore
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisThrottleStore**

# RedisThrottleStore

*Class* · `Spider\Security\Auth\Throttle\RedisThrottleStore`

A shared login-throttle store across servers — the Redis counterpart to {@see DatabaseThrottleStore} (roadmap §5's swappable backend requirement).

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

