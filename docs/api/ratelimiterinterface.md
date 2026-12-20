---
id: api.ratelimiterinterface
title: RateLimiterInterface
slug: /api/ratelimiterinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RateLimiterInterface**

# RateLimiterInterface

*Interface* · `Spider\Http\RateLimit\RateLimiterInterface`

Per-identity/per-route rate limiting (docs/security-and-api-spec.md §I.8, §I.10).

## Methods

### `hit(string $key, int $limit, int $windowSeconds): Spider\Http\RateLimit\Decision` {#ratelimiterinterface-hit}

Records one hit against $key and reports whether it is still within $limit for the current $windowSeconds window.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$limit` | `int` |  |
| `$windowSeconds` | `int` |  |

**Returns** `Spider\Http\RateLimit\Decision`
**Since** 1.0.0

### `prune(DateTimeImmutable $before): int` {#ratelimiterinterface-prune}

Deletes the counters of every window that ended before $before. The keys can hold client addresses, so prune them on a schedule.

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int` — The number of counters deleted; 0 for a store whose counters expire on their own.
**Since** 1.0.0

