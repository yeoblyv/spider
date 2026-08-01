---
id: api.tokenclaims
title: TokenClaims
slug: /api/tokenclaims
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenClaims**

# TokenClaims

*Class* · `Spider\Security\Token\TokenClaims`

The claims a valid, resolved token carries. Never includes the plaintext or hash.

## Methods

### `__construct(string $id, string $subjectId, string $family, Spider\Security\Token\TokenKind $kind, array $scopes, DateTimeImmutable $expiresAt): mixed` {#tokenclaims-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$subjectId` | `string` |  |
| `$family` | `string` |  |
| `$kind` | `Spider\Security\Token\TokenKind` |  |
| `$scopes` | `array` |  |
| `$expiresAt` | `DateTimeImmutable` |  |

**Returns** `mixed`
**Since** 1.0.0

### `hasScope(string $scope): bool` {#tokenclaims-hasscope}

| Parameter | Type | Description |
|---|---|---|
| `$scope` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

