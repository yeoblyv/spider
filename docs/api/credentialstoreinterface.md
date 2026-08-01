---
id: api.credentialstoreinterface
title: CredentialStoreInterface
slug: /api/credentialstoreinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CredentialStoreInterface**

# CredentialStoreInterface

*Interface* · `Spider\Security\Auth\CredentialStoreInterface`

The boundary between Guards and an application's own user storage. Spider
owns authentication mechanics, never the user table itself — an
application implements this once against its own model.

## Methods

### `findByLoginId(string $id): ?Spider\Security\Auth\Credential` {#credentialstoreinterface-findbyloginid}

Looked up by login identifier (e.g. email/username); null if none exists. Must not reveal via timing whether $id exists — see SessionGuard.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `?Spider\Security\Auth\Credential`
**Since** 1.0.0

### `findById(string|int $id): ?Spider\Security\Auth\Identity` {#credentialstoreinterface-findbyid}

Looked up by the identity's own primary id (e.g. from a resolved token's subject, or a stored session).

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string|int` |  |

**Returns** `?Spider\Security\Auth\Identity`
**Since** 1.0.0

### `upgradeHash(Spider\Security\Auth\Identity $identity, string $newHash): void` {#credentialstoreinterface-upgradehash}

Persists an upgraded password hash after a successful login whose stored hash used outdated cost parameters.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` |  |
| `$newHash` | `string` |  |

**Returns** `void`
**Since** 1.0.0

