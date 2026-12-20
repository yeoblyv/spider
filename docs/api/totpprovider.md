---
id: api.totpprovider
title: TotpProvider
slug: /api/totpprovider
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **TotpProvider**

# TotpProvider

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Security\Auth\Mfa\TotpProvider`

RFC 6238 TOTP (the "TOTP first" default from auth-toolkit-spec.md A5's
open decision), hand-rolled with PHP's built-in hash_hmac() rather than a
third-party 2FA package — the same "build the primitive" choice already
made for the queue drivers, the SMTP mailer, and S3's SigV4Signer. Its
HOTP core is verified against RFC 6238 Appendix B's own test vectors.
verify() checks a window of steps around "now" (±$window, one step each
side by default) to tolerate clock drift between the server and the
user's authenticator app — RFC 6238 §5.2 recommends allowing this.

## Methods

### `__construct(Spider\Security\Auth\Mfa\TotpSecretRepositoryInterface $secrets, Psr\Clock\ClockInterface $clock, int $digits, int $stepSeconds, int $window): mixed` {#totpprovider-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$secrets` | `Spider\Security\Auth\Mfa\TotpSecretRepositoryInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$digits` | `int` |  |
| `$stepSeconds` | `int` |  |
| `$window` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `isEnrolled(Spider\Security\Auth\Identity $identity): bool` {#totpprovider-isenrolled}

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` |  |

**Returns** `bool`
**Since** 1.0.0

### `verify(Spider\Security\Auth\Identity $identity, string $token): bool` {#totpprovider-verify}

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` |  |
| `$token` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `generateSecret(int $bytes): string` {#totpprovider-generatesecret}

A fresh, random base32-encoded secret for an application to persist via {@see TotpSecretRepositoryInterface} and show the user for provisioning.

| Parameter | Type | Description |
|---|---|---|
| `$bytes` | `int` |  |

**Returns** `string`
**Since** 1.0.0

