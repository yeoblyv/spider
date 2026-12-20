---
id: api.retentionpolicyinterface
title: RetentionPolicyInterface
slug: /api/retentionpolicyinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RetentionPolicyInterface**

# RetentionPolicyInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Compliance\Retention\RetentionPolicyInterface`

Defines a data retention policy for compliance purposes.
GDPR requires that data is kept no longer than necessary. Classes implementing
this interface define the TTL (Time To Live) for specific data records.

## Methods

### `isExpired(object|array $record): bool` {#retentionpolicyinterface-isexpired}

Determines if a given record is past its retention period and should be purged.

| Parameter | Type | Description |
|---|---|---|
| `$record` | `object|array` | The data record being evaluated. |

**Returns** `bool` — True if the data must be deleted.
**Since** 1.0.0

### `getTtlSeconds(): int` {#retentionpolicyinterface-getttlseconds}

Returns the maximum time-to-live for this type of data, in seconds.

**Returns** `int` — TTL in seconds.
**Since** 1.0.0

