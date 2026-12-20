---
id: api.passwordhasherinterface
title: PasswordHasherInterface
slug: /api/passwordhasherinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PasswordHasherInterface**

# PasswordHasherInterface

*Interface* · `Spider\Security\Password\PasswordHasherInterface`

argon2id password hashing with an application-wide pepper (docs/auth-toolkit-spec.md §3, §4).

## Methods

### `hash(string $plain): string` {#passwordhasherinterface-hash}

| Parameter | Type | Description |
|---|---|---|
| `$plain` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `verify(string $plain, string $hash): bool` {#passwordhasherinterface-verify}

Constant-time comparison of $plain against $hash.

| Parameter | Type | Description |
|---|---|---|
| `$plain` | `string` |  |
| `$hash` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `needsRehash(string $hash): bool` {#passwordhasherinterface-needsrehash}

Whether $hash was produced with cost parameters older than the hasher's current ones and should be regenerated on next successful login.

| Parameter | Type | Description |
|---|---|---|
| `$hash` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `dummyHash(): string` {#passwordhasherinterface-dummyhash}

A well-formed hash, built without hashing anything, that matches no password but costs as much to {@see verify()} as a real one made with the current parameters. Login code verifies unknown accounts against it, so response time does not reveal whether an account exists.

**Returns** `string`
**Since** 1.0.0

