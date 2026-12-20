---
id: api.mfarequiredexception
title: MfaRequiredException
slug: /api/mfarequiredexception
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **MfaRequiredException**

# MfaRequiredException

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Security\Auth\Mfa\MfaRequiredException`

Thrown when a user has provided a valid primary credential but requires a secondary
factor (MFA) to complete the authentication process.
This allows guards to halt the login flow and return a specific response (e.g.,
redirecting to an MFA challenge page or returning a 401 with a specific challenge code)
instead of treating the login as a complete failure.

## Methods

### `__construct(Spider\Security\Auth\Identity $identity, string $message, int $code, ?Throwable $previous): mixed` {#mfarequiredexception-__construct}

Constructs a new MfaRequiredException.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` | The user who successfully passed the primary authentication factor. |
| `$message` | `string` | The exception message. |
| `$code` | `int` | The exception code. |
| `$previous` | `?Throwable` | The previous throwable used for the exception chaining. |

**Returns** `mixed`
**Since** 1.0.0

### `getIdentity(): Spider\Security\Auth\Identity` {#mfarequiredexception-getidentity}

Returns the identity that successfully passed the primary authentication factor.

**Returns** `Identity`
**Since** 1.0.0

