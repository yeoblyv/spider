---
id: api.rediscache
title: RedisCache
slug: /api/rediscache
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisCache**

# RedisCache

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Cache\RedisCache`

A PSR-16 backend shared across servers — the missing piece ArrayCache (per-process) and FileCache (per-server) can't be for a multi-server deployment (roadmap §5).

## Methods

### `__construct(Spider\Redis\RedisClientInterface $redis, string $prefix): mixed` {#rediscache-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$redis` | `Spider\Redis\RedisClientInterface` |  |
| `$prefix` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `clear(): bool` {#rediscache-clear}

**Returns** `bool`
**Since** 1.0.0

