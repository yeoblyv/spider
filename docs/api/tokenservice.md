---
id: api.tokenservice
title: TokenService
slug: /api/tokenservice
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenService**

# TokenService

*Class* · `Spider\Security\Token\TokenService`

## Methods

### `__construct(Spider\Security\Token\TokenRepositoryInterface $repository, Spider\Security\Crypto\CryptoInterface $crypto, Psr\Clock\ClockInterface $clock, ?Spider\Observability\Alerting\AlertNotifierInterface $alerts, ?Spider\Security\Audit\AuditLoggerInterface $audit): mixed` {#tokenservice-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$repository` | `Spider\Security\Token\TokenRepositoryInterface` |  |
| `$crypto` | `Spider\Security\Crypto\CryptoInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$alerts` | `?Spider\Observability\Alerting\AlertNotifierInterface` |  |
| `$audit` | `?Spider\Security\Audit\AuditLoggerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `issue(Spider\Security\Auth\Identity $who, array $scopes, int $ttl, Spider\Security\Token\TokenKind $kind): Spider\Security\Token\IssuedToken` {#tokenservice-issue}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |
| `$scopes` | `array` |  |
| `$ttl` | `int` |  |
| `$kind` | `Spider\Security\Token\TokenKind` |  |

**Returns** `Spider\Security\Token\IssuedToken`
**Since** 1.0.0

### `issuePair(Spider\Security\Auth\Identity $who, array $scopes, int $accessTtl, int $refreshTtl): Spider\Security\Token\TokenPair` {#tokenservice-issuepair}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |
| `$scopes` | `array` |  |
| `$accessTtl` | `int` |  |
| `$refreshTtl` | `int` |  |

**Returns** `Spider\Security\Token\TokenPair`
**Since** 1.0.0

### `resolve(string $plaintext): ?Spider\Security\Token\TokenClaims` {#tokenservice-resolve}

| Parameter | Type | Description |
|---|---|---|
| `$plaintext` | `string` |  |

**Returns** `?Spider\Security\Token\TokenClaims`
**Since** 1.0.0

### `revoke(string $tokenId): void` {#tokenservice-revoke}

| Parameter | Type | Description |
|---|---|---|
| `$tokenId` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `revokeFamily(string $family): void` {#tokenservice-revokefamily}

| Parameter | Type | Description |
|---|---|---|
| `$family` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `rotate(string $plaintextRefreshToken, int $accessTtl, int $refreshTtl): Spider\Security\Token\TokenPair` {#tokenservice-rotate}

| Parameter | Type | Description |
|---|---|---|
| `$plaintextRefreshToken` | `string` |  |
| `$accessTtl` | `int` |  |
| `$refreshTtl` | `int` |  |

**Returns** `Spider\Security\Token\TokenPair`
**Since** 1.0.0

### `revokeAllFor(Spider\Security\Auth\Identity $who): int` {#tokenservice-revokeallfor}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |

**Returns** `int`
**Since** 1.0.0

### `listFor(Spider\Security\Auth\Identity $who): array` {#tokenservice-listfor}

| Parameter | Type | Description |
|---|---|---|
| `$who` | `Spider\Security\Auth\Identity` |  |

**Returns** `array`
**Since** 1.0.0

### `purge(DateTimeImmutable $before): int` {#tokenservice-purge}

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int`
**Since** 1.0.0

