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

Shared resolve-from-request logic for guards that authenticate from a
presented opaque token rather than id/secret credentials.
Only tokens of the kinds in $acceptedKinds authenticate, access tokens by
default. A refresh token is accepted only by
{@see TokenServiceInterface::rotate()}, never as a credential for a
request. logout() revokes the presented token.

## Methods

### `__construct(Spider\Security\Token\TokenServiceInterface $tokens, Spider\Security\Auth\CredentialStoreInterface $credentials, array $acceptedKinds): mixed` {#abstracttokenguard-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$tokens` | `Spider\Security\Token\TokenServiceInterface` |  |
| `$credentials` | `Spider\Security\Auth\CredentialStoreInterface` |  |
| `$acceptedKinds` | `array` | Token kinds this guard authenticates. |

**Returns** `mixed`
**Since** 1.0.0 The $acceptedKinds parameter.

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

### `claims(): ?Spider\Security\Token\TokenClaims` {#abstracttokenguard-claims}

**Returns** `?Spider\Security\Token\TokenClaims`
**Since** 1.0.0

### `logout(): void` {#abstracttokenguard-logout}

Revokes the presented token, when one authenticated, and forgets the identity.

**Returns** `void`
**Since** 1.0.0

