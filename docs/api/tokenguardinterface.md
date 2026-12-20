---
id: api.tokenguardinterface
title: TokenGuardInterface
slug: /api/tokenguardinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenGuardInterface**

# TokenGuardInterface

*Interface* · `Spider\Security\Auth\TokenGuardInterface`

A guard that authenticates from a presented token and keeps that token's
claims, so later checks (scopes, token id) can read them.

## Methods

### `claims(): ?Spider\Security\Token\TokenClaims` {#tokenguardinterface-claims}

The claims of the token that authenticated the current request, or null when none did.

**Returns** `?Spider\Security\Token\TokenClaims`
**Since** 1.0.0

