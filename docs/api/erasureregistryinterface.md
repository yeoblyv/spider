---
id: api.erasureregistryinterface
title: ErasureRegistryInterface
slug: /api/erasureregistryinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **ErasureRegistryInterface**

# ErasureRegistryInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Compliance\Erasure\ErasureRegistryInterface`

A registry of operations that must be executed when a user exercises their right to be forgotten.
Instead of hard-coding cascading deletes, modules register handlers here.
When erasure is requested, the registry executes all handlers to anonymize or delete
the data associated with a specific subject identifier, guaranteeing GDPR compliance.

## Methods

### `register(string $domain, callable $handler): void` {#erasureregistryinterface-register}

Registers a callback that handles data erasure/anonymization for a specific domain.

| Parameter | Type | Description |
|---|---|---|
| `$domain` | `string` | The domain or module name (e.g., 'marketing_emails'). |
| `$handler` | `callable` | A function receiving the subject ID to erase. |

**Returns** `void`
**Since** 1.0.0

### `erase(string $subjectId): void` {#erasureregistryinterface-erase}

Executes all registered erasure handlers for the given subject.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` | The identifier of the data subject (e.g., User ID). |

**Returns** `void`
**Since** 1.0.0

