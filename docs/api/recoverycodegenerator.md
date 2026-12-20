---
id: api.recoverycodegenerator
title: RecoveryCodeGenerator
slug: /api/recoverycodegenerator
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RecoveryCodeGenerator**

# RecoveryCodeGenerator

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Security\Auth\Mfa\RecoveryCodeGenerator`

Generates and verifies MFA recovery codes: a one-time fallback for when
the primary factor (e.g. a TOTP authenticator app) is unavailable.
Hashing goes through {@see CryptoInterface::hmac()} — the same primitive
{@see \Spider\Security\Token\TokenService} hashes opaque tokens with —
per auth-toolkit-spec.md A5's "recovery codes stored hashed": only
{@see RecoveryCode::$hash} is meant to be persisted, never the plaintext.
The hash names the key version that made it, so stored codes keep
verifying after an APP_KEY rotation while the old key stays in the ring.

## Methods

### `__construct(Spider\Security\Crypto\CryptoInterface $crypto): mixed` {#recoverycodegenerator-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$crypto` | `Spider\Security\Crypto\CryptoInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `generate(int $count): array` {#recoverycodegenerator-generate}

| Parameter | Type | Description |
|---|---|---|
| `$count` | `int` |  |

**Returns** `list<RecoveryCode>`
**Since** 1.0.0

### `verify(string $presentedCode, array $storedHashes): ?int` {#recoverycodegenerator-verify}

The index of the first entry in $storedHashes matching $presentedCode, or null if none does. A recovery code is single-use — the caller is responsible for removing/marking the matched hash consumed.

| Parameter | Type | Description |
|---|---|---|
| `$presentedCode` | `string` |  |
| `$storedHashes` | `array` |  |

**Returns** `?int`
**Since** 1.0.0

