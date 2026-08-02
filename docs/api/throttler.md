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

### `__construct(Spider\Security\Auth\Throttle\ThrottleStoreInterface $store, Psr\Clock\ClockInterface $clock, int $freeAttempts, int $baseDelaySeconds, int $maxDelaySeconds, ?Spider\Observability\Alerting\AlertNotifierInterface $alerts): mixed` {#throttler-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$store` | `Spider\Security\Auth\Throttle\ThrottleStoreInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$freeAttempts` | `int` |  |
| `$baseDelaySeconds` | `int` |  |
| `$maxDelaySeconds` | `int` |  |
| `$alerts` | `?Spider\Observability\Alerting\AlertNotifierInterface` |  |

**Returns** `mixed`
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

