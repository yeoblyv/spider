---
id: api.guardinterface
title: GuardInterface
slug: /api/guardinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **GuardInterface**

# GuardInterface

*Interface* · `Spider\Security\Auth\GuardInterface`

A pluggable authentication driver (docs/auth-toolkit-spec.md §4, §9). An
application selects a guard per pipeline (e.g. `session` for web,
`bearer`/`api-key` for an API).

## Methods

### `attempt(string $id, string $secret): Spider\Security\Auth\Identity` {#guardinterface-attempt}

Credential-based login (the `session` guard). A guard whose driver authenticates from a presented token instead (bearer, api-key) has no meaningful id/secret pair and throws \BadMethodCallException here.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$secret` | `string` |  |

**Returns** `Spider\Security\Auth\Identity`
**Throws** `AuthenticationException` — On invalid credentials or lockout. The message is identical for "unknown identifier" and "wrong secret", by design — see SessionGuard for why.
**Since** 1.0.0

### `check(): bool` {#guardinterface-check}

**Returns** `bool`
**Since** 1.0.0

### `user(): ?Spider\Security\Auth\Identity` {#guardinterface-user}

**Returns** `?Spider\Security\Auth\Identity`
**Since** 1.0.0

### `logout(): void` {#guardinterface-logout}

**Returns** `void`
**Since** 1.0.0

