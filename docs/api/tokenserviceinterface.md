---
id: api.tokenserviceinterface
title: TokenServiceInterface
slug: /api/tokenserviceinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenServiceInterface**

# TokenServiceInterface

*Interface* · `Spider\Security\Token\TokenServiceInterface`

Opaque tokens, hashed at rest (docs/auth-toolkit-spec.md §5, §9). Beyond the
spec's illustrative sketch, {@see rotate()} and {@see revokeFamily()} exist
to satisfy §5's explicit requirement for refresh-token rotation with reuse
detection, which the sketch's minimal interface doesn't show a method for.

## Methods

### `issue(Spider\Security\Auth\Identity $who, array $scopes, int $ttl, Spider\Security\Token\TokenKind $kind): Spider\Security\Token\IssuedToken` {#tokenserviceinterface-issue}

Issues a new token, starting a fresh family. Only `$plaintext` is returned — never persisted — and must be shown to the caller now; it cannot be recovered later.

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |
| `$scopes` | `array` |  |
| `$ttl` | `int` |  |
| `$kind` | `Spider\Security\Token\TokenKind` |  |

**Returns** `Spider\Security\Token\IssuedToken`
**Since** 1.0.0

### `resolve(string $plaintext): ?Spider\Security\Token\TokenClaims` {#tokenserviceinterface-resolve}

Looks up by HMAC hash; null if not found, expired, or revoked.

| Parameter | Type | Description |
|---|---|---|
| `$plaintext` | `string` |  |

**Returns** `?Spider\Security\Token\TokenClaims`
**Since** 1.0.0

### `revoke(string $tokenId): void` {#tokenserviceinterface-revoke}

Immediate: revokes a single token by its public id.

| Parameter | Type | Description |
|---|---|---|
| `$tokenId` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `revokeFamily(string $family): void` {#tokenserviceinterface-revokefamily}

Immediate: revokes every token descended from the same original issuance.

| Parameter | Type | Description |
|---|---|---|
| `$family` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `rotate(string $plaintextRefreshToken, int $ttl): Spider\Security\Token\IssuedToken` {#tokenserviceinterface-rotate}

Consumes a refresh token and issues its replacement in the same family. A refresh token is single-use: presenting one that was already rotated revokes its entire family and throws, since that can only mean the token chain has been compromised.

| Parameter | Type | Description |
|---|---|---|
| `$plaintextRefreshToken` | `string` |  |
| `$ttl` | `int` |  |

**Returns** `Spider\Security\Token\IssuedToken`
**Throws** `TokenReuseException` — When $plaintextRefreshToken was already rotated once.
**Throws** `InvalidTokenException` — When it is unknown or not a refresh token.
**Throws** `ExpiredTokenException` — When it has expired.
**Since** 1.0.0

### `revokeAllFor(Spider\Security\Auth\Identity $who): int` {#tokenserviceinterface-revokeallfor}

Logs $who out everywhere: revokes every token of the subject, access and refresh tokens alike.

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |

**Returns** `int` — The number of tokens revoked.
**Since** 1.0.0

### `listFor(Spider\Security\Auth\Identity $who): array` {#tokenserviceinterface-listfor}

The tokens of $who that are still usable, neither revoked nor expired, the latest expiry first. Claims only: plaintexts and hashes are never returned.

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |

**Returns** `list<TokenClaims>`
**Since** 1.0.0

### `purge(DateTimeImmutable $before): int` {#tokenserviceinterface-purge}

Deletes the tokens that expired, or were revoked, before $before. A purged refresh token is simply unknown: presenting it again is still refused, but no longer detected as reuse, so keep $before at least one refresh-token lifetime in the past.

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int` — The number of tokens deleted.
**Since** 1.0.0

