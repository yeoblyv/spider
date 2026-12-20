---
id: api.redisqueue
title: RedisQueue
slug: /api/redisqueue
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RedisQueue**

# RedisQueue

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Queue\RedisQueue`

A Redis-backed {@see QueueInterface} (roadmap §3's "at least DB and Redis
drivers"), using Redis's own data structures rather than SQL:
- `queue:{name}`             LIST   ready jobs (RPUSH/LPOP, FIFO)
- `queue:{name}:delayed`     ZSET   not-yet-due jobs, score = available-at unix timestamp
- `queue:{name}:processing`  HASH   in-flight reservations, id => serialized QueueEnvelope
- `queue:{name}:reserved`    ZSET   in-flight reservations, id => reservation-expiry unix timestamp
- `queue:{name}:dead`        LIST   exhausted-retry jobs, serialized DeadLetterEntry
- `queue:{name}:undecodable` LIST   raw payloads that could not be decoded (renamed job class, corrupt data)
As with {@see DatabaseQueue}, moving due/expired entries between these
structures is a best-effort sweep done from pop() rather than a single
atomic operation — Redis has no cross-key transaction that conditionally
moves an element based on another key's state (short of Lua scripting,
which this client abstraction does not expose). A pop() that races another
worker's pop() on the same due delayed job or expired reservation can very
rarely double-promote it into the ready list; the job itself still only
gets reserved by one pop() thereafter, since LPOP is atomic.

## Methods

### `__construct(Spider\Redis\RedisClientInterface $redis, Psr\Clock\ClockInterface $clock, Spider\Queue\RetryPolicy $retryPolicy, int $visibilityTimeoutSeconds): mixed` {#redisqueue-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$redis` | `Spider\Redis\RedisClientInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$retryPolicy` | `Spider\Queue\RetryPolicy` |  |
| `$visibilityTimeoutSeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `push(Spider\Queue\JobInterface $job, string $queue): string` {#redisqueue-push}

| Parameter | Type | Description |
|---|---|---|
| `$job` | `Spider\Queue\JobInterface` |  |
| `$queue` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `later(Spider\Queue\JobInterface $job, DateTimeImmutable $availableAt, string $queue): string` {#redisqueue-later}

| Parameter | Type | Description |
|---|---|---|
| `$job` | `Spider\Queue\JobInterface` |  |
| `$availableAt` | `DateTimeImmutable` |  |
| `$queue` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `pop(string $queue): ?Spider\Queue\QueuedJob` {#redisqueue-pop}

| Parameter | Type | Description |
|---|---|---|
| `$queue` | `string` |  |

**Returns** `?Spider\Queue\QueuedJob`
**Since** 1.0.0

### `delete(Spider\Queue\QueuedJob $queuedJob): void` {#redisqueue-delete}

| Parameter | Type | Description |
|---|---|---|
| `$queuedJob` | `Spider\Queue\QueuedJob` |  |

**Returns** `void`
**Since** 1.0.0

### `release(Spider\Queue\QueuedJob $queuedJob, Throwable $failure): void` {#redisqueue-release}

| Parameter | Type | Description |
|---|---|---|
| `$queuedJob` | `Spider\Queue\QueuedJob` |  |
| `$failure` | `Throwable` |  |

**Returns** `void`
**Since** 1.0.0

