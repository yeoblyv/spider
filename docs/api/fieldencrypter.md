---
id: api.fieldencrypter
title: FieldEncrypter
slug: /api/fieldencrypter
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **FieldEncrypter**

# FieldEncrypter

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Compliance\FieldEncrypter`

Automates field-level encryption for object properties classified as PII.
Uses PHP 8 Reflection to locate #[Pii] attributes on an object, encrypting
those properties via CryptoInterface before persistence, or decrypting them
after hydration. Operates in-place on the object.

## Methods

### `__construct(Spider\Security\Crypto\CryptoInterface $crypto): mixed` {#fieldencrypter-__construct}

Constructs a new FieldEncrypter.

| Parameter | Type | Description |
|---|---|---|
| `$crypto` | `Spider\Security\Crypto\CryptoInterface` | The cryptographic engine used to encrypt/decrypt strings. |

**Returns** `mixed`
**Since** 1.0.0

### `encrypt(object $entity): void` {#fieldencrypter-encrypt}

Finds #[Pii] attributes on $entity and encrypts their current values in-place.

| Parameter | Type | Description |
|---|---|---|
| `$entity` | `object` | The domain object or DTO containing data. |

**Returns** `void`
**Since** 1.0.0

### `decrypt(object $entity): void` {#fieldencrypter-decrypt}

Finds #[Pii] attributes on $entity and decrypts their current values in-place.

| Parameter | Type | Description |
|---|---|---|
| `$entity` | `object` | The domain object or DTO containing data. |

**Returns** `void`
**Since** 1.0.0

