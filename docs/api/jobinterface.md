---
id: api.jobinterface
title: JobInterface
slug: /api/jobinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **JobInterface**

# JobInterface

*Interface* · `Spider\Queue\JobInterface`

A unit of background work. Implementations are plain PHP objects —
PHP's native serialize()/unserialize() carries a job across the queue
boundary (see {@see QueueEnvelope}), so any typed property survives, not
just JSON-compatible scalars. A job's own class must stay autoloadable
under the same name for as long as anything might still be queued under
it — renaming a job class strands any job already enqueued against the
old name.

## Methods

### `handle(): void` {#jobinterface-handle}

**Returns** `void`
**Since** 1.0.0

