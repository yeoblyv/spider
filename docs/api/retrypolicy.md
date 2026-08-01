---
id: api.retrypolicy
title: RetryPolicy
slug: /api/retrypolicy
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RetryPolicy**

# RetryPolicy

*Class* · `Spider\Queue\RetryPolicy`

How many times a failing job is retried, and how long to wait before each further attempt (roadmap §3's retry-with-backoff requirement).

## Methods

### `__construct(int $maxAttempts, int $baseDelaySeconds): mixed` {#retrypolicy-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$maxAttempts` | `int` |  |
| `$baseDelaySeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `hasAttemptsLeft(int $attempts): bool` {#retrypolicy-hasattemptsleft}

| Parameter | Type | Description |
|---|---|---|
| `$attempts` | `int` |  |

**Returns** `bool`
**Since** 1.0.0

### `nextAttemptDelaySeconds(int $attempts): int` {#retrypolicy-nextattemptdelayseconds}

Exponential backoff: attempt 1 waits baseDelaySeconds, attempt 2 waits double that, and so on.

| Parameter | Type | Description |
|---|---|---|
| `$attempts` | `int` |  |

**Returns** `int`
**Since** 1.0.0

