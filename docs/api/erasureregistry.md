---
id: api.erasureregistry
title: ErasureRegistry
slug: /api/erasureregistry
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **ErasureRegistry**

# ErasureRegistry

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Compliance\Erasure\ErasureRegistry`

In-memory {@see ErasureRegistryInterface}: handlers are registered once
(typically at bootstrap, one per module that stores subject-linked data)
and invoked, in registration order, whenever {@see erase()} runs.

## Methods

### `register(string $domain, callable $handler): void` {#erasureregistry-register}

| Parameter | Type | Description |
|---|---|---|
| `$domain` | `string` |  |
| `$handler` | `callable` |  |

**Returns** `void`
**Since** 1.0.0

### `erase(string $subjectId): void` {#erasureregistry-erase}

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |

**Returns** `void`
**Since** 1.0.0

