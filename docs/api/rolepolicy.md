---
id: api.rolepolicy
title: RolePolicy
slug: /api/rolepolicy
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RolePolicy**

# RolePolicy

*Class* · `Spider\Security\Authorization\RolePolicy`

RBAC baseline (docs/auth-toolkit-spec.md §6): grants an action when $who
holds at least one of the roles configured for it. Function-level
(anti-BFLA) by nature — it gates the action itself, not a specific
resource instance. Deny-by-default: an action with no configured roles,
or an Identity that isn't role-aware, is denied.

## Methods

### `__construct(array $rolesByAction): mixed` {#rolepolicy-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$rolesByAction` | `array` | Action => roles permitted to perform it. |

**Returns** `mixed`
**Since** 1.0.0

### `allows(?Spider\Security\Auth\Identity $who, string $action, object|string $resource): bool` {#rolepolicy-allows}

A guest has no roles, so null is always denied.

| Parameter | Type | Description |
|---|---|---|
| `$who` | `?Spider\Security\Auth\Identity` |  |
| `$action` | `string` |  |
| `$resource` | `object|string` |  |

**Returns** `bool`
**Since** 1.0.0

