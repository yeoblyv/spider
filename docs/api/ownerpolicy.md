---
id: api.ownerpolicy
title: OwnerPolicy
slug: /api/ownerpolicy
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **OwnerPolicy**

# OwnerPolicy

*Class* · `Spider\Security\Authorization\OwnerPolicy`

Object-level anti-BOLA/IDOR baseline (docs/auth-toolkit-spec.md §6):
grants $actions only to the resource's own owner, read from the resource
instance itself — never inferred from a client-supplied id. Denies
outright for a function-level (class-string) resource, since there is no
instance to own yet.

## Methods

### `__construct(array $actions): mixed` {#ownerpolicy-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$actions` | `array` | Actions this policy grants to the owner; every other action is denied. |

**Returns** `mixed`
**Since** 1.0.0

### `allows(?Spider\Security\Auth\Identity $who, string $action, object|string $resource): bool` {#ownerpolicy-allows}

A guest owns nothing, so null is always denied.

| Parameter | Type | Description |
|---|---|---|
| `$who` | `?Spider\Security\Auth\Identity` |  |
| `$action` | `string` |  |
| `$resource` | `object|string` |  |

**Returns** `bool`
**Since** 1.0.0

