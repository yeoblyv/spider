---
id: api.keyring
title: KeyRing
slug: /api/keyring
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **KeyRing**

# KeyRing

*Class* · `Spider\Security\Crypto\KeyRing`

Versioned, rotatable root key material.
A KeyRing never generates or stores keys on disk itself — callers supply
raw key bytes sourced from the environment or a KMS/HSM (docs/auth-toolkit-spec.md §7).
Each version's root key is later expanded by {@see Crypto} into
purpose-specific subkeys via HKDF, so rotating one root key rotates every
derived purpose at once while old versions remain available to decrypt or
verify material issued before the rotation.

## Methods

### `__construct(array $keys, int $currentVersion): mixed` {#keyring-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$keys` | `array` | Key version (1 or greater) => raw root key bytes, at least {@see self::MIN_KEY_BYTES} long. Must contain $currentVersion. |
| `$currentVersion` | `int` | The version used for new encrypt/sign/hmac operations. |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When the set is empty, a version is below 1, a key is too short, or $currentVersion is missing. Messages name versions, never key material.
**Since** 1.0.0

### `versions(): array` {#keyring-versions}

Every key version in the ring: the current one first, then the others from newest to oldest by number.

**Returns** `list<int>`
**Since** 1.0.0

### `currentVersion(): int` {#keyring-currentversion}

**Returns** `int`
**Since** 1.0.0

### `currentKey(): string` {#keyring-currentkey}

**Returns** `string`
**Since** 1.0.0

### `key(int $version): string` {#keyring-key}

The root key for a specific (possibly retired-from-`current`, but still present) version, needed to decrypt/verify material issued before a rotation.

| Parameter | Type | Description |
|---|---|---|
| `$version` | `int` |  |

**Returns** `string`
**Throws** `\OutOfRangeException` — When $version has been fully removed from the ring.
**Since** 1.0.0

### `has(int $version): bool` {#keyring-has}

| Parameter | Type | Description |
|---|---|---|
| `$version` | `int` |  |

**Returns** `bool`
**Since** 1.0.0

