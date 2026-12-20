---
id: api.bearerguard
title: BearerGuard
slug: /api/bearerguard
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **BearerGuard**

# BearerGuard

*Class* · `Spider\Security\Auth\BearerGuard`

Authenticates from an `Authorization: Bearer <token>` header.

## Methods

### `__construct(Psr\Http\Message\ServerRequestInterface $request, Spider\Security\Token\TokenServiceInterface $tokens, Spider\Security\Auth\CredentialStoreInterface $credentials, array $acceptedKinds): mixed` {#bearerguard-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$tokens` | `Spider\Security\Token\TokenServiceInterface` |  |
| `$credentials` | `Spider\Security\Auth\CredentialStoreInterface` |  |
| `$acceptedKinds` | `array` | Token kinds this guard authenticates; access tokens by default. |

**Returns** `mixed`
**Since** 1.0.0

