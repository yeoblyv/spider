---
id: api.issuedtoken
title: IssuedToken
slug: /api/issuedtoken
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **IssuedToken**

# IssuedToken

*Class* · `Spider\Security\Token\IssuedToken`

A freshly issued token. `$plaintext` is presented to the client exactly
once here — only its HMAC hash is ever persisted (docs/auth-toolkit-spec.md §5).

## Methods

### `__construct(string $id, string $plaintext, string $family, Spider\Security\Token\TokenKind $kind, array $scopes, DateTimeImmutable $expiresAt): mixed` {#issuedtoken-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$plaintext` | `string` |  |
| `$family` | `string` |  |
| `$kind` | `Spider\Security\Token\TokenKind` |  |
| `$scopes` | `array` |  |
| `$expiresAt` | `DateTimeImmutable` |  |

**Returns** `mixed`
**Since** 1.0.0

