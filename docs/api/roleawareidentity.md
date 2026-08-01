---
id: api.roleawareidentity
title: RoleAwareIdentity
slug: /api/roleawareidentity
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RoleAwareIdentity**

# RoleAwareIdentity

*Interface* · `Spider\Security\Auth\RoleAwareIdentity`

An Identity that can also report its RBAC roles, for policies built on {@see \Spider\Security\Authorization\RolePolicy}. Optional — most of the toolkit works with plain Identity.

## Methods

### `roles(): array` {#roleawareidentity-roles}

**Returns** `list<string>`
**Since** 1.0.0

