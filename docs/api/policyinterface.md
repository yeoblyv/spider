---
id: api.policyinterface
title: PolicyInterface
slug: /api/policyinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PolicyInterface**

# PolicyInterface

*Interface* · `Spider\Security\Authorization\PolicyInterface`

One resource type's access rules (docs/auth-toolkit-spec.md §6, §9).
$resource is an object instance for an object-level check (anti-BOLA/IDOR
— ownership/permission verified against that specific instance) or a
class-string for a function-level check with no instance yet (anti-BFLA,
e.g. "can create a Post at all").
An implementation should return false for any action it does not
explicitly recognize — {@see Gate} already denies unregistered resource
types, but a policy covering only some actions of its resource type must
keep that same deny-by-default posture for the rest.
$who is null for a guest: a caller that is not authenticated. A policy
decides for guests explicitly, for example to allow reading a public
resource; a policy that does not expect guests returns false for null.

## Methods

### `allows(?Spider\Security\Auth\Identity $who, string $action, object|string $resource): bool` {#policyinterface-allows}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `?Spider\Security\Auth\Identity` |  |
| `$action` | `string` |  |
| `$resource` | `object|string` |  |

**Returns** `bool`
**Since** 1.0.0

