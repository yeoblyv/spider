---
id: api.tokenpair
title: TokenPair
slug: /api/tokenpair
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenPair**

# TokenPair

*Class* · `Spider\Security\Token\TokenPair`

An access token and the refresh token that renews it, issued together in
one family by {@see TokenServiceInterface::issuePair()} and
{@see TokenServiceInterface::rotate()}. Because they share the family,
detecting reuse of a refresh token revokes the access tokens issued with
it as well. Both plaintexts are shown to the client exactly once here.

## Methods

### `__construct(Spider\Security\Token\IssuedToken $access, Spider\Security\Token\IssuedToken $refresh): mixed` {#tokenpair-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$access` | `Spider\Security\Token\IssuedToken` |  |
| `$refresh` | `Spider\Security\Token\IssuedToken` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When the tokens are not an access and a refresh token of one family.
**Since** 1.0.0

### `family(): string` {#tokenpair-family}

The family both tokens belong to, for {@see TokenServiceInterface::revokeFamily()}.

**Returns** `string`
**Since** 1.0.0

