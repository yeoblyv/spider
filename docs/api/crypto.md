---
id: api.crypto
title: Crypto
slug: /api/crypto
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Crypto**

# Crypto

*Class* · `Spider\Security\Crypto\Crypto`

libsodium-backed implementation of {@see CryptoInterface}. No cryptographic
algorithm is implemented here — only composition of standard primitives
(docs/auth-toolkit-spec.md §0's "no custom crypto" rule): XChaCha20-Poly1305
AEAD, Ed25519, and HMAC-SHA-256.
Every operation derives a purpose-specific subkey from the KeyRing's
current root key via HKDF (RFC 5869) rather than using the root key
directly, so encryption, signing, and HMAC never share raw key material
even though they rotate together as one root key per version.

## Methods

### `__construct(Spider\Security\Crypto\KeyRing $keys): mixed` {#crypto-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$keys` | `Spider\Security\Crypto\KeyRing` |  |

**Returns** `mixed`
**Since** 1.0.0

### `encrypt(string $plaintext, string $context): string` {#crypto-encrypt}

| Parameter | Type | Description |
|---|---|---|
| `$plaintext` | `string` |  |
| `$context` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `decrypt(string $ciphertext, string $context): string` {#crypto-decrypt}

| Parameter | Type | Description |
|---|---|---|
| `$ciphertext` | `string` |  |
| `$context` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `sign(string $message): string` {#crypto-sign}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `verify(string $message, string $signature): bool` {#crypto-verify}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |
| `$signature` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `hmac(string $message): string` {#crypto-hmac}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `hmacCandidates(string $message): array` {#crypto-hmaccandidates}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `array`
**Since** 1.0.0

### `hmacVerify(string $message, string $expectedHmac): bool` {#crypto-hmacverify}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |
| `$expectedHmac` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

