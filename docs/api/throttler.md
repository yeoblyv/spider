---
id: api.throttler
title: Throttler
slug: /api/throttler
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Throttler**

# Throttler

*Class* · `Spider\Security\Auth\Throttle\Throttler`

Exponential-backoff throttling (docs/auth-toolkit-spec.md §4): the first
$freeAttempts failures are unthrottled, then each further failure roughly
doubles the wait before another attempt is allowed, capped at
$maxDelaySeconds — one mechanism that is simultaneously the required
throttling and, once the delay saturates at its cap, an effective lockout.

## Methods

### `__construct(Spider\Security\Auth\Throttle\ThrottleStoreInterface $store, Psr\Clock\ClockInterface $clock, int $freeAttempts, int $baseDelaySeconds, int $maxDelaySeconds, ?Spider\Observability\Alerting\AlertNotifierInterface $alerts, int $decaySeconds): mixed` {#throttler-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$store` | `Spider\Security\Auth\Throttle\ThrottleStoreInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$freeAttempts` | `int` |  |
| `$baseDelaySeconds` | `int` |  |
| `$maxDelaySeconds` | `int` |  |
| `$alerts` | `?Spider\Observability\Alerting\AlertNotifierInterface` |  |
| `$decaySeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `withFreeAttempts(int $freeAttempts): Spider\Security\Auth\Throttle\Throttler` {#throttler-withfreeattempts}

The same throttler with a different free budget, for a second kind of key (per account, per address) sharing the store and the delays.

| Parameter | Type | Description |
|---|---|---|
| `$freeAttempts` | `int` |  |

**Returns** `Spider\Security\Auth\Throttle\Throttler`
**Since** 1.0.0

### `tooManyAttempts(string $key): bool` {#throttler-toomanyattempts}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `retryAfter(string $key): int` {#throttler-retryafter}

Seconds until $key is allowed to attempt again; 0 if it already can.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `reserve(string $key): bool` {#throttler-reserve}

Counts an attempt before it is checked, and says whether it may go ahead. Reserving first means parallel attempts cannot all slip in before any failure is recorded: with an atomic store increment, each one gets its own count. An attempt past the free budget is allowed only when it is the one attempt the elapsed delay permits, that is, when no other attempt was counted between looking and counting.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `recordFailure(string $key): void` {#throttler-recordfailure}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `clear(string $key): void` {#throttler-clear}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

