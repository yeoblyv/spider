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

HMAC-SHA-256 of $message under the current key. Compare results with {@see hmacVerify()}, never `===`.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `hmacVerify(string $message, string $expectedHmac): bool` {#cryptointerface-hmacverify}

Constant-time comparison of an HMAC produced by {@see hmac()} against an expected value.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |
| `$expectedHmac` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

