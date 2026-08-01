---
id: api.queuedjob
title: QueuedJob
slug: /api/queuedjob
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **QueuedJob**

# QueuedJob

*Class* · `Spider\Queue\QueuedJob`

A job a worker just reserved via {@see QueueInterface::pop()}; pass it back to delete() or release() when done with it.

## Methods

### `__construct(string $id, Spider\Queue\JobInterface $job, int $attempts, string $queue): mixed` {#queuedjob-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$job` | `Spider\Queue\JobInterface` |  |
| `$attempts` | `int` |  |
| `$queue` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

