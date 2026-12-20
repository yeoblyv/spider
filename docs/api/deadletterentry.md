---
id: api.deadletterentry
title: DeadLetterEntry
slug: /api/deadletterentry
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **DeadLetterEntry**

# DeadLetterEntry

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Queue\DeadLetterEntry`

A job that exhausted its retries, as stored by {@see RedisQueue}'s
dead-letter list (the DB driver uses dedicated `queue_dead_letters`
columns instead — see its migration — so it has no need for this DTO).

## Methods

### `__construct(string $id, string $queue, Spider\Queue\JobInterface $job, int $attempts, string $error, string $failedAt): mixed` {#deadletterentry-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$queue` | `string` |  |
| `$job` | `Spider\Queue\JobInterface` |  |
| `$attempts` | `int` |  |
| `$error` | `string` |  |
| `$failedAt` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

