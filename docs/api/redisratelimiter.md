---
id: api.redisratelimiter
title: RedisRateLimiter
slug: /api/redisratelimiter
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisRateLimiter**

# RedisRateLimiter

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Http\RateLimit\RedisRateLimiter`

A shared rate limiter across servers — the Redis counterpart to {@see DatabaseRateLimiter} (roadmap §5's swappable backend requirement).

## Methods

### `__construct(Spider\Redis\RedisClientInterface $redis, string $prefix): mixed` {#redisratelimiter-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$redis` | `Spider\Redis\RedisClientInterface` |  |
| `$prefix` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `hit(string $key, int $limit, int $windowSeconds): Spider\Http\RateLimit\Decision` {#redisratelimiter-hit}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$limit` | `int` |  |
| `$windowSeconds` | `int` |  |

**Returns** `Spider\Http\RateLimit\Decision`
**Since** 1.0.0

### `prune(DateTimeImmutable $before): int` {#redisratelimiter-prune}

Returns 0 without touching Redis: every counter expires with its window.

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int`
**Since** 1.0.0

