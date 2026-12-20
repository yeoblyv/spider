---
id: api.argon2passwordhasher
title: Argon2PasswordHasher
slug: /api/argon2passwordhasher
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Argon2PasswordHasher**

# Argon2PasswordHasher

*Class* · `Spider\Security\Password\Argon2PasswordHasher`

argon2id (memory-hard) hashing with an application-wide pepper applied via
HMAC-SHA-256 before hashing (docs/auth-toolkit-spec.md §3, §4).
The pepper is supplied by the caller, sourced from the environment or a
KMS/HSM — never stored alongside the password table it protects, so a
stolen table alone is not crackable at scale.

## Methods

### `__construct(string $pepper, array $options): mixed` {#argon2passwordhasher-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$pepper` | `string` | Secret HMAC key, disjoint from the password store. |
| `$options` | `array` | Argon2id cost parameters; unset keys fall back to PHP's PASSWORD_ARGON2ID defaults. |

**Returns** `mixed`
**Since** 1.0.0

### `hash(string $plain): string` {#argon2passwordhasher-hash}

| Parameter | Type | Description |
|---|---|---|
| `$plain` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `verify(string $plain, string $hash): bool` {#argon2passwordhasher-verify}

| Parameter | Type | Description |
|---|---|---|
| `$plain` | `string` |  |
| `$hash` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `needsRehash(string $hash): bool` {#argon2passwordhasher-needsrehash}

| Parameter | Type | Description |
|---|---|---|
| `$hash` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `dummyHash(): string` {#argon2passwordhasher-dummyhash}

**Returns** `string`
**Since** 1.0.0

