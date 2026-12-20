---
id: api.mfaproviderinterface
title: MfaProviderInterface
slug: /api/mfaproviderinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **MfaProviderInterface**

# MfaProviderInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Security\Auth\Mfa\MfaProviderInterface`

A provider for verifying a secondary authentication factor (MFA).
Supports various MFA mechanisms like TOTP (Time-based One-Time Password)
or backup codes. Modern passwordless flows (WebAuthn) may use specialized
interfaces like PasskeyProviderInterface instead.

## Methods

### `verify(Spider\Security\Auth\Identity $identity, string $token): bool` {#mfaproviderinterface-verify}

Verifies a multi-factor authentication token against a user's enrolled factor.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` | The user attempting authentication. |
| `$token` | `string` | The code or token provided by the user. |

**Returns** `bool` — True if the token is valid for the given identity.
**Since** 1.0.0

### `isEnrolled(Spider\Security\Auth\Identity $identity): bool` {#mfaproviderinterface-isenrolled}

Determines if the user has enrolled in this MFA factor.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` | The user. |

**Returns** `bool` — True if enrolled.
**Since** 1.0.0

