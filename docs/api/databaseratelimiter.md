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
not persist between requests and could not limit anything on its own;
the same reasoning applies to {@see \Spider\Security\Auth\Throttle\DatabaseThrottleStore}.
See Migrations/ for the `rate_limits` table this expects.
Counts are exact under concurrent requests: the counter is changed by a
single UPDATE in the database, never by writing back a value computed in
PHP. hit() must not run inside a caller's transaction, because the row for a
new key is created by an INSERT that has to commit on its own.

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
**Throws** `\InvalidArgumentException` — When $windowSeconds is shorter than one second.
**Throws** `\RuntimeException` — When the hit cannot be recorded.
**Since** 1.0.0

### `prune(DateTimeImmutable $before): int` {#databaseratelimiter-prune}

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int`
**Since** 1.0.0

