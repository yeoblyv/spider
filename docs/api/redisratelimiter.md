---
id: api.redisratelimiter
title: RedisRateLimiter
slug: /api/redisratelimiter
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisRateLimiter**

# RedisRateLimiter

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

