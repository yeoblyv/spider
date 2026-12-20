---
id: api.undecodablejobexception
title: UndecodableJobException
slug: /api/undecodablejobexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **UndecodableJobException**

# UndecodableJobException

*Class* · `Spider\Queue\UndecodableJobException`

A queued payload could not be turned back into a job: its class no longer
exists, or the stored bytes are corrupt. The message names the problem and
never contains the payload, which may hold personal data.

