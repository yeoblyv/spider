---
id: api.tokenrecord
title: TokenRecord
slug: /api/tokenrecord
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenRecord**

# TokenRecord

*Class* · `Spider\Security\Token\TokenRecord`

Storage-layer representation of a token — the boundary between {@see TokenService} and {@see TokenRepositoryInterface}. Never leaves the service as-is (compare {@see TokenClaims}).

## Methods

### `__construct(string $id, string $hash, string $subjectId, string $family, Spider\Security\Token\TokenKind $kind, array $scopes, DateTimeImmutable $expiresAt, ?DateTimeImmutable $revokedAt): mixed` {#tokenrecord-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$hash` | `string` |  |
| `$subjectId` | `string` |  |
| `$family` | `string` |  |
| `$kind` | `Spider\Security\Token\TokenKind` |  |
| `$scopes` | `array` |  |
| `$expiresAt` | `DateTimeImmutable` |  |
| `$revokedAt` | `?DateTimeImmutable` |  |

**Returns** `mixed`
**Since** 1.0.0

