---
id: api.throttlestoreinterface
title: ThrottleStoreInterface
slug: /api/throttlestoreinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ThrottleStoreInterface**

# ThrottleStoreInterface

*Interface* · `Spider\Security\Auth\Throttle\ThrottleStoreInterface`

Persists failure counts for {@see Throttler}. Spider's default,
DatabaseThrottleStore, is deliberately database-backed rather than an
in-process counter: PHP-FPM is a shared-nothing execution model
(ADR-0001), so per-worker memory does not persist between requests and
cannot throttle anything on its own.

## Methods

### `get(string $key): ?Spider\Security\Auth\Throttle\ThrottleState` {#throttlestoreinterface-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?Spider\Security\Auth\Throttle\ThrottleState`
**Since** 1.0.0

### `increment(string $key, DateTimeImmutable $when): Spider\Security\Auth\Throttle\ThrottleState` {#throttlestoreinterface-increment}

Records one more failure for $key "now", returning the updated state.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$when` | `DateTimeImmutable` |  |

**Returns** `Spider\Security\Auth\Throttle\ThrottleState`
**Since** 1.0.0

### `clear(string $key): void` {#throttlestoreinterface-clear}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `prune(DateTimeImmutable $before): int` {#throttlestoreinterface-prune}

Deletes the state of every key whose last failure was before $before. The stored keys hold login ids and client addresses, so prune them on a schedule; a cutoff older than the throttle's decay changes no decision.

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int` — The number of keys deleted; 0 for a store that cannot list its keys.
**Since** 1.0.0

