---
id: api.databaseratelimiter
title: DatabaseRateLimiter
slug: /api/databaseratelimiter
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DatabaseRateLimiter**

# DatabaseRateLimiter

*Class* · `Spider\Http\RateLimit\DatabaseRateLimiter`

Fixed-window counter, database-backed rather than in-process: PHP-FPM's
shared-nothing execution model (ADR-0001) means per-worker memory would
not persist between requests and could not limit anything on its own —
the same reasoning behind {@see \Spider\Security\Auth\Throttle\DatabaseThrottleStore}.
See Migrations/ for the `rate_limits` table this expects.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Psr\Clock\ClockInterface $clock, string $table): mixed` {#databaseratelimiter-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$table` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `hit(string $key, int $limit, int $windowSeconds): Spider\Http\RateLimit\Decision` {#databaseratelimiter-hit}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$limit` | `int` |  |
| `$windowSeconds` | `int` |  |

**Returns** `Spider\Http\RateLimit\Decision`
**Since** 1.0.0

