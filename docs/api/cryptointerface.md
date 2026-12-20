---
id: api.cryptointerface
title: CryptoInterface
slug: /api/cryptointerface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CryptoInterface**

# CryptoInterface

*Interface* · `Spider\Security\Crypto\CryptoInterface`

A single facade over the framework's libsodium-backed primitives — no
cryptographic algorithm is implemented outside this module (docs/auth-toolkit-spec.md §0, §7).

## Methods

### `encrypt(string $plaintext, string $context): string` {#cryptointerface-encrypt}

Authenticated encryption (XChaCha20-Poly1305). $context binds the ciphertext to its usage (e.g. a table/column name) without being secret.

| Parameter | Type | Description |
|---|---|---|
| `$plaintext` | `string` |  |
| `$context` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `decrypt(string $ciphertext, string $context): string` {#cryptointerface-decrypt}

| Parameter | Type | Description |
|---|---|---|
| `$ciphertext` | `string` |  |
| `$context` | `string` |  |

**Returns** `string`
**Throws** `CryptoException` — When $ciphertext is malformed or authentication fails (wrong key, context, or tampering).
**Since** 1.0.0

### `sign(string $message): string` {#cryptointerface-sign}

Detached Ed25519 signature over $message, encoded together with the signing key's version.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `verify(string $message, string $signature): bool` {#cryptointerface-verify}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |
| `$signature` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `hmac(string $message): string` {#cryptointerface-hmac}

HMAC-SHA-256 of $message under the current key, as `v<key version>:<64 lowercase hex>` (at most 76 characters), so a stored value records which key made it. Compare results with {@see hmacVerify()}, never `===`.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `hmacCandidates(string $message): array` {#cryptointerface-hmaccandidates}

{@see hmac()} of $message under every key in the ring, current key first, for looking up a value stored before a key rotation.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `list<string>`
**Since** 1.0.0

### `hmacVerify(string $message, string $expectedHmac): bool` {#cryptointerface-hmacverify}

Constant-time check of a value produced by {@see hmac()}: recomputed with the key version the value names. False when that version is no longer in the ring or the value is not in the `v<n>:<hex>` format.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |
| `$expectedHmac` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

