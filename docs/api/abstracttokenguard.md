---
id: api.abstracttokenguard
title: AbstractTokenGuard
slug: /api/abstracttokenguard
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AbstractTokenGuard**

# AbstractTokenGuard

*Abstract class* · `Spider\Security\Auth\AbstractTokenGuard`

Shared resolve-from-request logic for guards that authenticate from a presented opaque token rather than id/secret credentials.

## Methods

### `__construct(Spider\Security\Token\TokenServiceInterface $tokens, Spider\Security\Auth\CredentialStoreInterface $credentials): mixed` {#abstracttokenguard-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$tokens` | `Spider\Security\Token\TokenServiceInterface` |  |
| `$credentials` | `Spider\Security\Auth\CredentialStoreInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `attempt(string $id, string $secret): Spider\Security\Auth\Identity` {#abstracttokenguard-attempt}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$secret` | `string` |  |

**Returns** `Spider\Security\Auth\Identity`
**Since** 1.0.0

### `check(): bool` {#abstracttokenguard-check}

**Returns** `bool`
**Since** 1.0.0

### `user(): ?Spider\Security\Auth\Identity` {#abstracttokenguard-user}

**Returns** `?Spider\Security\Auth\Identity`
**Since** 1.0.0

### `logout(): void` {#abstracttokenguard-logout}

**Returns** `void`
**Since** 1.0.0

