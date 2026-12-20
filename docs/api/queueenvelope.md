---
id: api.queueenvelope
title: QueueEnvelope
slug: /api/queueenvelope
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **QueueEnvelope**

# QueueEnvelope

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Queue\QueueEnvelope`

The record a driver actually stores/transmits: a job plus the metadata
needed to track it (id for lookup, attempts for retry/dead-letter
decisions). Serialized via PHP's native serialize() — written and read
back only by Spider's own queue drivers, never from request input, the
same trust boundary as a cache entry or a session (see FileCache's own
docblock for the same point made about its unserialize() use).

## Methods

### `__construct(string $id, Spider\Queue\JobInterface $job, int $attempts): mixed` {#queueenvelope-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$job` | `Spider\Queue\JobInterface` |  |
| `$attempts` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

