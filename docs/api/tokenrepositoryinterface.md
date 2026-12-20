---
id: api.tokenrepositoryinterface
title: TokenRepositoryInterface
slug: /api/tokenrepositoryinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenRepositoryInterface**

# TokenRepositoryInterface

*Interface* · `Spider\Security\Token\TokenRepositoryInterface`

Storage boundary for token records, so {@see TokenService} never depends on a concrete database.

## Methods

### `insert(Spider\Security\Token\TokenRecord $record): void` {#tokenrepositoryinterface-insert}

| Parameter | Type | Description |
|---|---|---|
| `$record` | `Spider\Security\Token\TokenRecord` |  |

**Returns** `void`
**Since** 1.0.0

### `findByHash(string $hash): ?Spider\Security\Token\TokenRecord` {#tokenrepositoryinterface-findbyhash}

Looked up regardless of expiry/revocation state — callers decide what those mean.

| Parameter | Type | Description |
|---|---|---|
| `$hash` | `string` |  |

**Returns** `?Spider\Security\Token\TokenRecord`
**Since** 1.0.0

### `revokeById(string $id): void` {#tokenrepositoryinterface-revokebyid}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `revokeIfActive(string $id): bool` {#tokenrepositoryinterface-revokeifactive}

Revoke the token only if it is not revoked yet. Of several concurrent calls for the same token, exactly one returns true.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool` — True when this call revoked the token.
**Since** 1.0.0

### `revokeByFamily(string $family): void` {#tokenrepositoryinterface-revokebyfamily}

| Parameter | Type | Description |
|---|---|---|
| `$family` | `string` |  |

**Returns** `void`
**Since** 1.0.0

