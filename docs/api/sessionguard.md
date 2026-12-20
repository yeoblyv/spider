---
id: api.sessionguard
title: SessionGuard
slug: /api/sessionguard
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SessionGuard**

# SessionGuard

*Class* · `Spider\Security\Auth\SessionGuard`

Password-based login against the session (docs/auth-toolkit-spec.md §4).
Anti-enumeration: attempt() runs a password_verify()-shaped check against
a fixed dummy hash even when the identifier does not exist, and returns
the exact same exception message either way, so neither response content
nor timing reveals whether an account exists.
Session lifecycle: the session ID is rotated on both login and logout
(fixation prevention), and user() enforces idle + absolute timeouts,
logging out and returning null once either elapses.

## Methods

### `__construct(Spider\Http\Session\SessionInterface $session, Spider\Security\Auth\CredentialStoreInterface $credentials, Spider\Security\Password\PasswordHasherInterface $passwords, Spider\Security\Auth\Throttle\Throttler $throttler, Psr\Clock\ClockInterface $clock, string $clientIp, int $idleTimeoutSeconds, int $absoluteTimeoutSeconds, ?Spider\Security\Audit\AuditLoggerInterface $audit, ?Spider\Security\Csrf\CsrfTokenManager $csrf, int $accountFreeAttempts, int $ipFreeAttempts): mixed` {#sessionguard-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$session` | `Spider\Http\Session\SessionInterface` |  |
| `$credentials` | `Spider\Security\Auth\CredentialStoreInterface` |  |
| `$passwords` | `Spider\Security\Password\PasswordHasherInterface` |  |
| `$throttler` | `Spider\Security\Auth\Throttle\Throttler` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$clientIp` | `string` |  |
| `$idleTimeoutSeconds` | `int` |  |
| `$absoluteTimeoutSeconds` | `int` |  |
| `$audit` | `?Spider\Security\Audit\AuditLoggerInterface` |  |
| `$csrf` | `?Spider\Security\Csrf\CsrfTokenManager` |  |
| `$accountFreeAttempts` | `int` |  |
| `$ipFreeAttempts` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `attempt(string $id, string $secret): Spider\Security\Auth\Identity` {#sessionguard-attempt}

Throttling uses three keys. Per account and client address (the guard's throttler budget) slows guessing at one account from one place without locking its owner out elsewhere; per account across all addresses ($accountFreeAttempts) caps distributed guessing; per address ($ipFreeAttempts) caps one source spraying many accounts. The account is the SHA-256 of the trimmed, lower-cased login id, so case variants share a budget and no login id is stored in the throttle table. Account keys are counted before the password is checked, so parallel attempts cannot slip past the budget; the address key counts failures only and is never cleared by a successful login.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$secret` | `string` |  |

**Returns** `Spider\Security\Auth\Identity`
**Since** 1.0.0

### `check(): bool` {#sessionguard-check}

**Returns** `bool`
**Since** 1.0.0

### `user(): ?Spider\Security\Auth\Identity` {#sessionguard-user}

**Returns** `?Spider\Security\Auth\Identity`
**Since** 1.0.0

### `logout(): void` {#sessionguard-logout}

**Returns** `void`
**Since** 1.0.0

