---
id: api.jobpayload
title: JobPayload
slug: /api/jobpayload
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **JobPayload**

# JobPayload

*Class* · `Spider\Queue\JobPayload`

Turns stored queue payloads back into objects without letting a bad
payload crash the worker. unserialize() reports malformed input through
warnings and returns false or an incomplete object for unknown classes;
each of those becomes an {@see UndecodableJobException}.

## Methods

### `decodeJob(string $payload): Spider\Queue\JobInterface` {#jobpayload-decodejob}

| Parameter | Type | Description |
|---|---|---|
| `$payload` | `string` |  |

**Returns** `Spider\Queue\JobInterface`
**Throws** `UndecodableJobException` — When the payload is not a serialized job.
**Since** 1.0.0

### `decodeEnvelope(string $payload): Spider\Queue\QueueEnvelope` {#jobpayload-decodeenvelope}

| Parameter | Type | Description |
|---|---|---|
| `$payload` | `string` |  |

**Returns** `Spider\Queue\QueueEnvelope`
**Throws** `UndecodableJobException` — When the payload is not a serialized queue envelope.
**Since** 1.0.0

