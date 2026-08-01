---
id: api.decision
title: Decision
slug: /api/decision
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Decision**

# Decision

*Class* · `Spider\Http\RateLimit\Decision`

The outcome of one {@see RateLimiterInterface::hit()} call.

## Methods

### `__construct(bool $allowed, int $remaining, int $retryAfterSeconds): mixed` {#decision-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$allowed` | `bool` |  |
| `$remaining` | `int` |  |
| `$retryAfterSeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

