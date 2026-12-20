---
id: api.apikeyguard
title: ApiKeyGuard
slug: /api/apikeyguard
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ApiKeyGuard**

# ApiKeyGuard

*Class* · `Spider\Security\Auth\ApiKeyGuard`

Authenticates from a header carrying the opaque token directly (default `X-Api-Key`), for machine-to-machine callers.

## Methods

### `__construct(Psr\Http\Message\ServerRequestInterface $request, Spider\Security\Token\TokenServiceInterface $tokens, Spider\Security\Auth\CredentialStoreInterface $credentials, string $headerName, array $acceptedKinds): mixed` {#apikeyguard-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$tokens` | `Spider\Security\Token\TokenServiceInterface` |  |
| `$credentials` | `Spider\Security\Auth\CredentialStoreInterface` |  |
| `$headerName` | `string` |  |
| `$acceptedKinds` | `array` | Token kinds this guard authenticates; access tokens by default. |

**Returns** `mixed`
**Since** 1.0.0

