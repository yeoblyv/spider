---
id: api.gate
title: Gate
slug: /api/gate
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Gate**

# Gate

*Class* · `Spider\Security\Authorization\Gate`

The single, deny-by-default authorization enforcement point
(docs/auth-toolkit-spec.md §6: "complete mediation" — every access
decision, web or API, flows through here). A resource type with no
registered policy is denied, not merely unchecked.
A null identity is a guest. The Gate passes guests to the registered
policy like anyone else, so a policy can allow public reads; it does not
decide for them itself.

## Methods

### `__construct(?Spider\Security\Audit\AuditLoggerInterface $audit): mixed` {#gate-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$audit` | `?Spider\Security\Audit\AuditLoggerInterface` | Receives an 'authz.denied' event for every denied authorize(). |

**Returns** `mixed`
**Since** 1.0.0

### `register(string $resourceClass, Spider\Security\Authorization\PolicyInterface $policy): void` {#gate-register}

| Parameter | Type | Description |
|---|---|---|
| `$resourceClass` | `string` |  |
| `$policy` | `Spider\Security\Authorization\PolicyInterface` |  |

**Returns** `void`
**Since** 1.0.0

### `allows(?Spider\Security\Auth\Identity $who, string $action, object|string $resource): bool` {#gate-allows}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `?Spider\Security\Auth\Identity` |  |
| `$action` | `string` |  |
| `$resource` | `object|string` |  |

**Returns** `bool`
**Since** 1.0.0

### `denies(?Spider\Security\Auth\Identity $who, string $action, object|string $resource): bool` {#gate-denies}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `?Spider\Security\Auth\Identity` |  |
| `$action` | `string` |  |
| `$resource` | `object|string` |  |

**Returns** `bool`
**Since** 1.0.0

### `authorize(?Spider\Security\Auth\Identity $who, string $action, object|string $resource): void` {#gate-authorize}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `?Spider\Security\Auth\Identity` |  |
| `$action` | `string` |  |
| `$resource` | `object|string` |  |

**Returns** `void`
**Throws** `AuthorizationException` — When $who, or a guest for null, is not permitted $action on $resource.
**Since** 1.0.0

