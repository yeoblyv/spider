---
id: api.throttlestate
title: ThrottleState
slug: /api/throttlestate
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ThrottleState**

# ThrottleState

*Class* · `Spider\Security\Auth\Throttle\ThrottleState`

Failure count and the timestamp of the most recent one, for a single throttle key.

## Methods

### `__construct(int $attempts, DateTimeImmutable $lastAttemptAt): mixed` {#throttlestate-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$attempts` | `int` |  |
| `$lastAttemptAt` | `DateTimeImmutable` |  |

**Returns** `mixed`
**Since** 1.0.0

