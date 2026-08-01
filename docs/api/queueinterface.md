---
id: api.queueinterface
title: QueueInterface
slug: /api/queueinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **QueueInterface**

# QueueInterface

*Interface* · `Spider\Queue\QueueInterface`

A background job queue with at-least-once delivery: retry with backoff on
failure, a dead-letter path once retries are exhausted (roadmap §3). Jobs
are reserved, not destructively popped, so a worker that crashes mid-job
doesn't lose it — see each driver's own visibility-timeout handling.

## Methods

### `push(Spider\Queue\JobInterface $job, string $queue): string` {#queueinterface-push}

Enqueues $job, available immediately. Returns an opaque id identifying this specific enqueued job.

| Parameter | Type | Description |
|---|---|---|
| `$job` | `Spider\Queue\JobInterface` |  |
| `$queue` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `later(Spider\Queue\JobInterface $job, DateTimeImmutable $availableAt, string $queue): string` {#queueinterface-later}

Enqueues $job, not available until $availableAt.

| Parameter | Type | Description |
|---|---|---|
| `$job` | `Spider\Queue\JobInterface` |  |
| `$availableAt` | `DateTimeImmutable` |  |
| `$queue` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `pop(string $queue): ?Spider\Queue\QueuedJob` {#queueinterface-pop}

Reserves and returns the next available job on $queue, or null if none is ready right now.

| Parameter | Type | Description |
|---|---|---|
| `$queue` | `string` |  |

**Returns** `?Spider\Queue\QueuedJob`
**Since** 1.0.0

### `delete(Spider\Queue\QueuedJob $queuedJob): void` {#queueinterface-delete}

Marks $queuedJob as successfully completed, removing it permanently.

| Parameter | Type | Description |
|---|---|---|
| `$queuedJob` | `Spider\Queue\QueuedJob` |  |

**Returns** `void`
**Since** 1.0.0

### `release(Spider\Queue\QueuedJob $queuedJob, Throwable $failure): void` {#queueinterface-release}

Returns $queuedJob for another attempt after its retry policy's backoff delay, or — once attempts are exhausted — moves it to the dead-letter queue instead.

| Parameter | Type | Description |
|---|---|---|
| `$queuedJob` | `Spider\Queue\QueuedJob` |  |
| `$failure` | `Throwable` |  |

**Returns** `void`
**Since** 1.0.0

