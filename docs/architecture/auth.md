---
id: architecture.auth
title: Security & Auth
slug: /architecture/auth
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Security & Auth**

# Security & Auth

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

Four layers, each with one job: `Crypto`/`KeyRing` turn raw key material into rotatable primitives; a `GuardInterface` implementation answers "who is this request" for one authentication style; `TokenService` issues and resolves the opaque tokens the token-based guards check against; `Gate`/`PolicyInterface` answer "is this identity allowed to do that" once authentication is settled. `docs/auth-toolkit-spec.md` [R1] is the normative design (threat model, ASVS mapping, phase plan) — this page is how the pieces actually fit together in code.

## On this page

- [Overview](#overview)
- [Guards: three ways to establish identity](#guards-three-ways-to-establish-identity)
- [Sessions and CSRF](#sessions-and-csrf)
- [TokenService and refresh rotation](#tokenservice-and-refresh-rotation)
- [Crypto and key rotation](#crypto-and-key-rotation)
- [Gate and PolicyInterface](#gate-and-policyinterface)
- [API](#api)
- [See also](#see-also)
- [References](#references)

---

## Overview

```text
                    ┌─ SessionGuard ──── CredentialStoreInterface (app-owned)
request ──> Guard ──┼─ BearerGuard ───┐
                    └─ ApiKeyGuard ───┴─ TokenService ── TokenRepositoryInterface
                                                                │
                                                          Crypto::hmac()
                                                                │
                                                     tokens table (hash only)

Identity ──> Gate::authorize($who, $action, $resource) ──> PolicyInterface (per resource type)
```

Every guard implements the same three-method `GuardInterface` [R2] (`attempt()`, `check()`, `user()`, `logout()`) regardless of *how* it authenticates, so `ApiAuthMiddleware`/`AuthEnforceMiddleware` and application code work against the interface, never a concrete guard. What a guard authenticates *against* is application-owned: `CredentialStoreInterface` for password logins, `TokenRepositoryInterface` (via `TokenService`) for bearer/API-key tokens — Spider ships the mechanics, never a `users` table.

## Guards: three ways to establish identity

**`SessionGuard`** — password login against the session. Two things about `attempt()` are deliberate, not incidental:

```php
$verified = $this->passwords->verify($secret, $credential === null ? $this->dummyHash : $credential->passwordHash);
if ($credential === null || !$verified) {
    throw new AuthenticationException('Invalid credentials.');
}
```

**Login throttling.** `attempt()` checks three budgets before it verifies a password:

| Key | Default budget | Purpose |
|---|---|---|
| `acct:<account>\|ip:<address>` | the `Throttler`'s free attempts (3) | slows guessing at one account from one place without locking its owner out from anywhere else |
| `acct:<account>` | `$accountFreeAttempts` (50) | caps guessing at one account spread over many addresses |
| `ip:<address>` | `$ipFreeAttempts` (20) | caps one address spraying many accounts |

`<account>` is the SHA-256 of the trimmed, lower-cased login id, so `Alice@Example.com` and ` alice@example.com` share one budget and no login id is stored in the throttle table; applications with case-sensitive identifiers normalize before calling `attempt()`. Past a budget, attempts wait an exponentially growing delay, and failures are forgotten an hour after the last one. The two account keys are counted before the password is checked (`Throttler::reserve()`), so parallel attempts cannot all slip in at once, and they are cleared by a successful login; the address key counts failures only and is never cleared by a login, so logging into one's own account does not reset the budget for spraying others. Unknown logins are verified against `PasswordHasherInterface::dummyHash()`, a hash that matches nothing but costs as much to check as a real one, so neither the message nor the response time reveals whether an account exists; building a guard hashes nothing.

Construct it with the client address from `ClientIp::of($request)`, not `REMOTE_ADDR`: behind a load balancer every request has the balancer's `REMOTE_ADDR`, and the per-IP login throttle would then lock out everyone at once. `ClientIp` reads the address `ServerRequestFactory` resolved through `TRUSTED_PROXIES`.

An unknown identifier still runs a full `password_verify()`-shaped check against a fixed dummy hash, and the exception message is identical either way — so neither response timing nor content tells an attacker whether an account exists (anti-enumeration, auth-toolkit-spec.md §4). `user()` separately enforces idle and absolute session timeouts, logging out and returning `null` once either elapses; both login and logout rotate the session ID (fixation prevention).

**`BearerGuard`** and **`ApiKeyGuard`** — both extend `AbstractTokenGuard`, which resolves an `Authorization: Bearer <token>` or `X-Api-Key: <token>` header (respectively) through `TokenServiceInterface::resolve()`. Neither has a meaningful `attempt(string $id, string $secret)` — a token guard authenticates from a presented token, not an id/secret pair — so that method throws `\BadMethodCallException`.

Token guards authenticate only the token kinds they accept: access tokens by default (`TokenKind::Access`). A refresh token never authenticates a request; it is accepted only by `TokenServiceInterface::rotate()`. To accept other kinds, pass them as the last constructor argument, for example `new BearerGuard($request, $tokens, $credentials, [TokenKind::Access, TokenKind::Refresh])`. Both guards implement `TokenGuardInterface`, whose `claims()` returns the presented token's `TokenClaims` (id, subject, family, kind, scopes, expiry). `logout()` on a token guard revokes the presented token, so the same plaintext stops working immediately.

`ApiAuthMiddleware` attaches the identity as the `identity` request attribute and, for a token guard, the claims as `auth.claims` (`ApiAuthMiddleware::CLAIMS_ATTRIBUTE`). Its responses carry `Cache-Control: no-store` unless the handler set its own Cache-Control, so data meant for one caller is never cached; error responses carry it already. `RequireScopeMiddleware` runs after it and requires every listed scope. Without claims it answers 401; with a missing scope it answers 403 with `WWW-Authenticate: Bearer error="insufficient_scope", scope="..."`. Register it as a container service and attach it to routes through a `MiddlewareReference`, so cached routes can restore it:

```php
$di->set('scope.reports.read', fn () => new RequireScopeMiddleware(['reports:read']));

$routes->add(
    Route::controller(HttpMethod::GET, '/reports', ReportController::class, 'index')
        ->withMiddleware(new MiddlewareReference($di, 'scope.reports.read'))
);
```

Security failures are answered by status, never by a 500 and never with their message:

| Exception | Web pipeline (`ErrorMiddleware`) | API pipeline (`ApiErrorMiddleware`) |
|---|---|---|
| `AuthenticationException` | 401 | 401 problem+json, `WWW-Authenticate: Bearer` |
| `TokenException` (`InvalidTokenException`, `ExpiredTokenException`, `TokenReuseException`) | 401 | 401 problem+json, `WWW-Authenticate: Bearer` |
| `AuthorizationException` (a `Gate` denial) | 403 | 403 problem+json |
| `ValidationException` | 422 | 422 problem+json with field errors |

These are expected outcomes: they are logged at warning with the exception class only and never sent to the error reporter.

## Sessions and CSRF

`NativeSession` is the only code that touches PHP's native session (`session_*()` and `$_SESSION`); everything else, `SessionGuard` and the CSRF token included, goes through `SessionInterface`. That way a configured handler, such as `RedisSessionHandler`, and one cookie policy always apply:

- the cookie is `HttpOnly`, `SameSite=Lax` and scoped to `/`, and `Secure` when the request is HTTPS. The skeleton takes the scheme from the request as resolved through `TRUSTED_PROXIES`, so HTTPS terminated by a load balancer still gets a secure cookie;
- sessions start in strict mode with cookies only, so an id the server never issued (a planted one, for session fixation) is replaced instead of adopted. `RedisSessionHandler` implements `validateId()` for this, and `updateTimestamp()` to keep unchanged sessions alive;
- a session started elsewhere makes `NativeSession::start()` throw, instead of silently running with another cookie policy.

`CsrfTokenManager` keeps the per-session CSRF token in the session. The token is created when a page first renders it with `$csrf_field()`. `CsrfMiddleware` checks it, from the `_csrf` form field or the `X-CSRF-Token` header, on POST, PUT, PATCH and DELETE; an empty or missing token never validates and is refused without reading the session. So a request that renders no form, such as a static file, an error page or a refused POST, starts no session and gets no session cookie. Give `SessionGuard` the same manager and it rotates the token together with the session id on login and logout, so a token captured before a privilege change is useless after it.

## TokenService and refresh rotation

A token's plaintext is generated once, ≥256 bits of entropy, shown to the caller exactly one time (`IssuedToken::$plaintext`), and never stored:

```php
private function newPlaintext(): string
{
    return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}
```

Only its HMAC (`Crypto::hmac()`, keyed via `KeyRing`) is persisted: `resolve(string $plaintext)` re-hashes the presented token and looks up the hash, so a full dump of the `tokens` table yields nothing usable.

### Access and refresh tokens

Every token belongs to a family. `issue()` creates a standalone token that starts a family of its own, for API keys and other credentials that are not refreshed. A login that hands out a refresh token calls `issuePair()` instead: it returns a `TokenPair` whose access token and refresh token share one new family, and both carry the granted scopes.

```php
// Login: a 15-minute access token and a 14-day refresh token by default.
$pair = $tokens->issuePair($user, ['reports:read']);
// Send $pair->access->plaintext and $pair->refresh->plaintext to the client, once.

// Refresh: consumes the refresh token and returns a new pair in the same family.
$pair = $tokens->rotate($presentedRefreshToken);
```

`rotate()` keeps the scopes of the presented refresh token and takes both lifetimes in seconds, counted from the rotation: `$accessTtl` (default 900) and `$refreshTtl` (default 1209600, 14 days). `issuePair()` takes the same two parameters with the same defaults. Refresh tokens are single-use: a rotation revokes the presented one. It does not revoke access tokens issued earlier in the family; they stay valid until they expire, which is why access tokens should be short-lived.

If a refresh token that was already rotated is presented again, a sign that a copy exists somewhere it should not, the *entire family* is revoked: the refresh tokens, the access token issued at login, the access tokens issued by every rotation and the pair the last rotation returned. An `AlertNotifierInterface::alert()` fires at `Critical` severity and `TokenReuseException` is thrown, which the API pipeline answers with 401; after that, every access token of the family is rejected with 401 as well. Standalone tokens from `issue()` and the subject's other families are not affected; `revokeAllFor()` logs the subject out everywhere.

Consuming the presented token is a single conditional update (`TokenRepositoryInterface::revokeIfActive()`), so of two parallel rotations of one token exactly one succeeds; the other is handled as reuse. The new pair is stored before the presented token is consumed, so when a replay revokes the family, the pair issued by the rotation that succeeded is revoked with it.

### Audit events and alerts

`SessionGuard`, `TokenService` and `Gate` accept an optional `AuditLoggerInterface` (the skeleton passes its dedicated audit log to the services it builds) and record logins, logouts, the token lifecycle and authorization denials; see [Audit log](./observability.md#audit-log) for the event list. Alerts from `TokenService` and `Throttler` carry no login ids or IP addresses.

### Logging out everywhere, listing and purging

`TokenServiceInterface::revokeAllFor($who)` revokes every token of a subject, access and refresh tokens alike, and returns how many it revoked; use it after a password change or a suspected compromise. `listFor($who)` returns the subject's tokens that are still usable, as `TokenClaims` without plaintexts or hashes, for a "where am I signed in" page. Both cast the identity's id to a string, as `issue()` and `issuePair()` do.

Nothing deletes tokens, throttle state or rate-limit counters on its own. Run a scheduled command, for example daily, that calls:

```php
$now = $clock->now();
$tokens->purge($now->modify('-30 days'));   // at least one refresh-token lifetime ago
$throttleStore->prune($now->modify('-1 day'));
$rateLimiter->prune($now->modify('-1 hour'));
```

Keep the token cutoff at least one refresh-token lifetime in the past: a purged revoked refresh token is merely unknown, so presenting it again is refused but no longer detected as reuse. A throttle or rate-limit cutoff older than the throttle's decay and the longest window changes no decision. To erase a subject's data, call `TokenRepositoryInterface::deleteBySubject()` from the application's erasure handler. [ADR-0008](../adr/0008-store-lifecycle.md) records which stores have these operations.

## Crypto and key rotation

`KeyRing` holds one or more versioned root keys (sourced from the environment or a KMS — it never generates or persists key material itself) and names one as `current`. `Crypto` never uses a root key directly: every operation (`encrypt`/`decrypt`, `sign`/`verify`, `hmac`/`hmacVerify`) derives a purpose-specific subkey from the root via HKDF first, so one rotatable root key safely serves all three purposes without key reuse across them. Ciphertext and signatures embed the key *version* they were produced with, so rotating `KeyRing`'s current version doesn't break decrypting/verifying material issued under an older one — as long as that older version is still present in the ring.

The skeleton builds the ring from the environment at boot, with `KeyRingFactory`: `APP_KEY` is the current key and `APP_PREVIOUS_KEYS` (comma-separated) the older ones, all base64 and at least 32 bytes. A missing, malformed or short key stops both entry points. A key's version is derived from its bytes, so a key keeps its version when it moves from `APP_KEY` to `APP_PREVIOUS_KEYS`, and nobody numbers keys by hand. The container then provides `KeyRing`, `CryptoInterface`, `TokenServiceInterface`, `Throttler` and `Gate` as shared services. `PasswordHasherInterface` uses its own `APP_PEPPER`, never `APP_KEY`, so rotating the key never touches password hashes. Guards are request-scoped and are not container services.

```php
$keyRing = KeyRingFactory::fromEnvironmentValues($appKey, $previousKeys);
$crypto = new Crypto($keyRing);

$ciphertext = $crypto->encrypt($plaintext); // under the current key
$crypto->decrypt($olderCiphertext);         // still works while its key is in the ring
$crypto->hmac($token);                      // "v<version>:<64 hex>"
```

Token hashes and MFA recovery-code hashes are HMACs in the `v<version>:<hex>` form, so they record the key that made them. `TokenService` looks a presented token up under every key in the ring, current key first, and recovery codes verify against the version they name.

### Rotating the application key

1. Generate a new key: `php -r "echo base64_encode(random_bytes(32));"`.
2. Set it as `APP_KEY` and move the old value into `APP_PREVIOUS_KEYS`.
3. Deploy. New tokens, codes and ciphertext use the new key; existing ones keep working.
4. Wait at least as long as the longest refresh-token lifetime, and for as long as recovery codes and encrypted data made with the old key must stay usable.
5. Remove the old key from `APP_PREVIOUS_KEYS` and deploy again.

Removing a key invalidates every token, recovery code, signature and ciphertext made with it.

## Gate and PolicyInterface

`Gate` is the single authorization choke point (auth-toolkit-spec.md §6's "complete mediation"): a resource type with no registered `PolicyInterface` is **denied outright**, not merely unchecked.

```php
$gate->register(Post::class, new OwnerPolicy());
$gate->authorize($currentUser, 'edit', $post); // throws AuthorizationException if denied
```

`Gate::authorize()` records every denial in the audit log as `authz.denied`; `allows()` and `denies()` record nothing, because they are also used to decide what to show.

`PolicyInterface::allows()` takes either a resource *instance* — an object-level check verifying ownership/permission against that specific row (closes BOLA/IDOR: the id being checked comes from the loaded resource, never a client-supplied parameter) — or a *class-string* for a function-level check with no instance yet, e.g. "can this identity create a `Post` at all" (closes BFLA). `OwnerPolicy` grants an action only to a resource's own owner, read from the instance itself; `RolePolicy` is the RBAC baseline. ABAC needs no dedicated class — `PolicyInterface` is already general enough for an application's own attribute logic in a custom implementation.

### Guests

A guest, a caller that is not authenticated, is a `null` identity. The Gate passes it to the registered policy like any other caller, so a resource that guests may read is still decided by its policy, in the one place every check goes through. An unregistered resource stays denied, and the shipped `OwnerPolicy` and `RolePolicy` deny `null` for every action.

```php
final class ArticlePolicy implements PolicyInterface
{
    public function allows(?Identity $who, string $action, object|string $resource): bool
    {
        if ($action === 'view') {
            return $resource instanceof Article && $resource->isPublished();
        }

        // Every other action needs a signed-in author.
        return $who !== null && $resource instanceof Article && $resource->authorId() === $who->id();
    }
}

$gate->register(Article::class, new ArticlePolicy());
$gate->allows($guard->user(), 'view', $article); // user() is null for a guest
```

## API

- [`GuardInterface`](../api/guardinterface.md)
- [`SessionGuard`](../api/sessionguard.md) / [`BearerGuard`](../api/bearerguard.md) / [`ApiKeyGuard`](../api/apikeyguard.md)
- [`TokenService`](../api/tokenservice.md) / [`TokenPair`](../api/tokenpair.md)
- [`Crypto`](../api/crypto.md) / [`KeyRing`](../api/keyring.md)
- [`Gate`](../api/gate.md) / [`PolicyInterface`](../api/policyinterface.md)

## See also

- [Kernel](./kernel.md)
- [Container](./container.md)
- [ADR-0008: Store lifecycle](../adr/0008-store-lifecycle.md)

## References

- [R1]: ../auth-toolkit-spec.md "Authentication & Authorization Toolkit specification"
- [R2]: ../api/guardinterface.md "GuardInterface — API reference"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
