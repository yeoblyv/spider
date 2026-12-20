---
id: api.base32
title: Base32
slug: /api/base32
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **Base32**

# Base32

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Security\Auth\Mfa\Base32`

RFC 4648 base32 — encodes a raw TOTP secret into the alphanumeric form
authenticator apps expect for manual entry/QR provisioning, hand-rolled
since PHP has no built-in base32 codec (base64/hex only).

## Methods

### `encode(string $data): string` {#base32-encode}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `decode(string $data): string` {#base32-decode}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `string` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When $data contains a character outside the base32 alphabet.
**Since** 1.0.0

