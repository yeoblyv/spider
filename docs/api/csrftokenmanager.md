---
id: api.csrftokenmanager
title: CsrfTokenManager
slug: /api/csrftokenmanager
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CsrfTokenManager**

# CsrfTokenManager

*Class* · `Spider\Security\Csrf\CsrfTokenManager`

The per-session CSRF token, stored through {@see SessionInterface} so the
configured session handler and cookie policy always apply.
An empty token, on either side, never validates. {@see rotate()} replaces
the token; the session guard calls it on login and logout, so a token
seen before a privilege change is useless after it.

## Methods

### `__construct(Spider\Http\Session\SessionInterface $session): mixed` {#csrftokenmanager-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$session` | `Spider\Http\Session\SessionInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `token(): string` {#csrftokenmanager-token}

The current token, created on first use: 64 hex characters.

**Returns** `string`
**Since** 1.0.0

### `validate(?string $token): bool` {#csrftokenmanager-validate}

Constant-time check of a submitted token; false when either side is missing or empty. A missing or empty submission is refused without reading the session, so it starts none.

| Parameter | Type | Description |
|---|---|---|
| `$token` | `?string` |  |

**Returns** `bool`
**Since** 1.0.0

### `rotate(): string` {#csrftokenmanager-rotate}

Stores and returns a fresh token.

**Returns** `string`
**Since** 1.0.0

