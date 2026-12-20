---
id: api.nullauditlogger
title: NullAuditLogger
slug: /api/nullauditlogger
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **NullAuditLogger**

# NullAuditLogger

*Class* · `Spider\Security\Audit\NullAuditLogger`

Discards audit events: the default for components whose audit logger is
optional.

## Methods

### `log(string $action, ?Spider\Security\Auth\Identity $actor, string $resource, array $context): void` {#nullauditlogger-log}

| Parameter | Type | Description |
|---|---|---|
| `$action` | `string` |  |
| `$actor` | `?Spider\Security\Auth\Identity` |  |
| `$resource` | `string` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

