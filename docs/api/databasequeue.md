---
id: api.databasequeue
title: DatabaseQueue
slug: /api/databasequeue
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DatabaseQueue**

# DatabaseQueue

*Class* · `Spider\Queue\DatabaseQueue`

A database-backed {@see QueueInterface} (roadmap §3's "at least DB and
Redis drivers"). See Migrations/ for the `queue_jobs`/`queue_dead_letters`
tables this expects.
A row whose payload cannot be decoded (a renamed job class, corrupt data)
moves to `queue_dead_letters` with an error naming the problem, and pop()
goes on to the next row.
Jobs are popped oldest first by availability time. Jobs that become
available in the same second are popped in an unspecified order.
pop()'s concurrency safety is best-effort, not as strong as a driver-level
`SELECT ... FOR UPDATE SKIP LOCKED` (MySQL 8+ only — SQLite has no
row-level locking at all, and this framework runs tests against SQLite):
it selects the oldest eligible candidate, then updates it conditionally
on still being eligible. If another worker reserved it in between, the
UPDATE's row count is 0 and this call reports nothing available rather
than double-processing; a later pop() picks the job up on a subsequent
attempt instead.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Psr\Clock\ClockInterface $clock, Spider\Queue\RetryPolicy $retryPolicy, int $visibilityTimeoutSeconds): mixed` {#databasequeue-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$retryPolicy` | `Spider\Queue\RetryPolicy` |  |
| `$visibilityTimeoutSeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `push(Spider\Queue\JobInterface $job, string $queue): string` {#databasequeue-push}

| Parameter | Type | Description |
|---|---|---|
| `$job` | `Spider\Queue\JobInterface` |  |
| `$queue` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `later(Spider\Queue\JobInterface $job, DateTimeImmutable $availableAt, string $queue): string` {#databasequeue-later}

| Parameter | Type | Description |
|---|---|---|
| `$job` | `Spider\Queue\JobInterface` |  |
| `$availableAt` | `DateTimeImmutable` |  |
| `$queue` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `pop(string $queue): ?Spider\Queue\QueuedJob` {#databasequeue-pop}

| Parameter | Type | Description |
|---|---|---|
| `$queue` | `string` |  |

**Returns** `?Spider\Queue\QueuedJob`
**Since** 1.0.0

### `delete(Spider\Queue\QueuedJob $queuedJob): void` {#databasequeue-delete}

| Parameter | Type | Description |
|---|---|---|
| `$queuedJob` | `Spider\Queue\QueuedJob` |  |

**Returns** `void`
**Since** 1.0.0

### `release(Spider\Queue\QueuedJob $queuedJob, Throwable $failure): void` {#databasequeue-release}

| Parameter | Type | Description |
|---|---|---|
| `$queuedJob` | `Spider\Queue\QueuedJob` |  |
| `$failure` | `Throwable` |  |

**Returns** `void`
**Since** 1.0.0

