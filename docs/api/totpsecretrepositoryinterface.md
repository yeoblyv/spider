---
id: api.totpsecretrepositoryinterface
title: TotpSecretRepositoryInterface
slug: /api/totpsecretrepositoryinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **TotpSecretRepositoryInterface**

# TotpSecretRepositoryInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Security\Auth\Mfa\TotpSecretRepositoryInterface`

The storage boundary between {@see TotpProvider} and an application's own
user model — a TOTP secret is a per-user attribute, the same boundary
{@see \Spider\Security\Auth\CredentialStoreInterface} draws for passwords,
implemented once per application rather than shipped as a generic default.

## Methods

### `secretFor(Spider\Security\Auth\Identity $identity): ?string` {#totpsecretrepositoryinterface-secretfor}

The base32-encoded TOTP secret enrolled for $identity, or null if not enrolled.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` |  |

**Returns** `?string`
**Since** 1.0.0

