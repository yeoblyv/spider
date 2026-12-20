---
id: api.recoverycode
title: RecoveryCode
slug: /api/recoverycode
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **RecoveryCode**

# RecoveryCode

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Security\Auth\Mfa\RecoveryCode`

A recovery code's one-time plaintext (show to the user now, never again) paired with the hash an application persists.

## Methods

### `__construct(string $plaintext, string $hash): mixed` {#recoverycode-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$plaintext` | `string` |  |
| `$hash` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

