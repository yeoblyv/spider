---
id: api.credential
title: Credential
slug: /api/credential
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Credential**

# Credential

*Class* · `Spider\Security\Auth\Credential`

An identity paired with its stored password hash, as looked up by {@see CredentialStoreInterface::findByLoginId()}.

## Methods

### `__construct(Spider\Security\Auth\Identity $identity, string $passwordHash): mixed` {#credential-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` |  |
| `$passwordHash` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

