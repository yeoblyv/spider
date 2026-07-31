---
id: spec.auth-toolkit
title: Authentication & Authorization Toolkit — Technical Specification
slug: /spec/auth-toolkit
category: Specification
since: 1.0.0
status: draft
---

[Docs](./README.md) / [Specification](./README.md) / **Auth Toolkit**

# Authentication & Authorization Toolkit — Technical Specification

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![crypto](https://img.shields.io/badge/crypto-libsodium%20only-2ea44f)
![tokens](https://img.shields.io/badge/tokens-opaque%20%2B%20hashed-5b4fe0)

This specification defines a native authentication and authorization toolkit that Spider provides to application developers. The toolkit is a **security reference**: it composes proven, standard cryptographic primitives into a hardened, ergonomic API with secure defaults. Requirements use RFC 2119 keywords (**MUST**, **SHOULD**, **MAY**).

## On this page

- [Goal & the "no custom crypto" rule](#0-goal--the-no-custom-crypto-rule)
- [Standard primitives](#1-standard-primitives)
- [Threat model](#2-threat-model)
- [Making leaked data unusable](#3-making-leaked-data-unusable)
- [Authentication](#4-authentication)
- [Tokens](#5-tokens)
- [Authorization](#6-authorization)
- [Cryptography module & key management](#7-cryptography-module--key-management)
- [Developer API](#8-developer-api)
- [Target interfaces](#9-target-interfaces)
- [Phased delivery](#10-phased-delivery)
- [Definition of Done](#definition-of-done)
- [Open decisions](#open-decisions)
- [References](#references)

---

## 0. Goal & the "no custom crypto" rule

The toolkit must set a reference-grade bar for auth security. That bar is reached by **correct composition of vetted primitives**, not by inventing algorithms.

**Rule (non-negotiable): do not design custom cryptographic algorithms.**

- **Kerckhoffs's principle.** Security must rest on the secrecy of the *key*, never the secrecy of the algorithm. A private algorithm violates this by definition.
- **Assurance comes from public cryptanalysis.** Standard primitives are trusted because they survived decades of expert attack. A new algorithm has zero such assurance and almost certainly hides a fatal flaw.
- **Where innovation is allowed and encouraged:** the *protocol* and *format* built on top of primitives, the secure defaults, the key-management model, the developer ergonomics, and the observability of auth events. Designing a hardened token format on standard primitives (as PASETO does versus JWT) is legitimate; designing a cipher is not.

Any proposal to replace a primitive with a bespoke construction is rejected at review.

## 1. Standard primitives

The toolkit uses only these, all available in stock PHP (libsodium is bundled since 7.2):

| Purpose | Primitive |
|---|---|
| Password hashing | `argon2id` via `password_hash(PASSWORD_ARGON2ID)` |
| Symmetric encryption (at rest) | XChaCha20-Poly1305 AEAD (`sodium_crypto_aead_*`) |
| Signatures | Ed25519 (`sodium_crypto_sign_*`) |
| Key derivation | `sodium_crypto_pwhash` / HKDF (`hash_hkdf`) |
| MAC / token hashing | HMAC-SHA-256 (`hash_hmac`), SHA-256 |
| Randomness | `random_bytes` (CSPRNG only) |
| Constant-time compare | `hash_equals` / `sodium_memcmp` |
| MFA | TOTP (RFC 6238), WebAuthn / passkeys |
| Delegation | OAuth 2.1 / OIDC (as an adapter, not a reimplementation) |

## 2. Threat model

**Assets.** Credentials, session and API tokens, signing/encryption keys, MFA secrets, PII.

**Adversaries.** Unauthenticated attacker (credential stuffing, brute force, token guessing); authenticated attacker (privilege escalation, IDOR/BOLA); attacker who has **already exfiltrated the database** (must still gain nothing usable); MITM; malicious plugin.

**Key requirement — assume the database leaks.** A dump of every table **MUST NOT** yield a usable password, a usable token, or readable sensitive data. This drives [§3](#3-making-leaked-data-unusable).

## 3. Making leaked data unusable

This is achieved entirely with standard mechanisms: one-way hashing and encryption whose key lives elsewhere.

- **Passwords.** `argon2id` (memory-hard) with a per-user salt (automatic) **and** an application-wide **pepper** stored outside the database (environment / KMS / HSM). A stolen table without the pepper is not crackable at scale.
- **Tokens (sessions & API).** The database stores **only a hash** of the token (HMAC-SHA-256 with a server key, or SHA-256). The plaintext token is shown to the client once and never persisted. A leaked table yields hashes that cannot be presented as credentials.
- **Sensitive data / PII at rest.** Encrypt with XChaCha20-Poly1305 AEAD using **envelope encryption**: data keys are themselves encrypted by a master key held in a KMS/HSM. Leaked ciphertext is useless without the master key.
- **Separation of secrets and data.** Pepper and keys are never in the same store as the data they protect.
- **Time-bounding.** Short token TTLs plus revocation shrink the value of anything that does leak.

> **Note.** "Impossible to use leaked data" = one-way hashing (passwords, tokens) + encryption with a key stored separately (data). No secret algorithm is involved or needed.

## 4. Authentication

- **Guards / drivers.** Pluggable authentication drivers behind one interface: `session`, `bearer-token`, `api-key`, `passkey` (WebAuthn). An application selects a guard per pipeline (web vs API).
- **Password service.** `argon2id` hashing with tuned cost parameters and automatic rehash-on-login when parameters change; pepper applied via HMAC before hashing.
- **MFA.** First-class TOTP (RFC 6238) and WebAuthn/passkeys; recovery codes stored hashed.
- **Anti-abuse.** Per-identity and per-IP throttling, exponential backoff, and account lockout on repeated failure (credential-stuffing / brute-force defense). Uniform timing and messages to avoid user enumeration.
- **Session lifecycle.** Secure cookie flags, ID rotation on privilege change, idle + absolute timeouts, optional server-side store, fixation prevention.

## 5. Tokens

**Chosen model: opaque tokens, hashed at rest.** (Decision recorded; PASETO available later as an opt-in stateless adapter behind the same `TokenService` interface.)

- Generate with `random_bytes` (≥ 256 bits); present to the client as a URL-safe string once.
- Persist **only** `hash = HMAC-SHA-256(server_key, token)`; look up by hash; compare in constant time.
- Store scopes, subject, `expires_at`, and `revoked_at`; deny if expired or revoked.
- **Revocation is immediate** (delete/flag the row) — the primary advantage over stateless tokens.
- Support short-lived access tokens + longer-lived refresh tokens; rotate refresh tokens on use (detect reuse → revoke the family).

## 6. Authorization

- **Central policy layer, deny-by-default.** All access decisions flow through one enforcement point (complete mediation).
- **Object-level checks (anti-BOLA/IDOR).** Ownership/permission is verified against the specific resource instance, never inferred from a client-supplied ID.
- **Function-level checks (anti-BFLA).** Role/permission gates on privileged actions.
- **Models.** RBAC out of the box; ABAC via attribute-based policies for finer control.
- Authorization is enforced identically for web and API pipelines.

## 7. Cryptography module & key management

- A single `Crypto` facade over libsodium: `encrypt`/`decrypt` (AEAD), `sign`/`verify` (Ed25519), `hash`, `hmac`, `kdf`. No cryptographic code lives outside it.
- **Key management (`KeyRing`).** Keys are versioned and rotatable; every ciphertext/token records the key version so old material verifies during rotation. Master keys come from a KMS/HSM or, at minimum, the environment — never the repository or the database.
- Key rotation is a first-class operation with a documented runbook; compromised keys can be retired without data loss.

## 8. Developer API

The API is small, safe by default, and hard to misuse. Illustrative usage:

```php
// Registration
$hash = $auth->passwords()->hash($plainPassword);      // argon2id + pepper
$user = $users->create($email, $hash);

// Login (web guard) with throttling and MFA
$auth->guard('session')->attempt($email, $plainPassword);   // throws on lockout / bad creds
if ($auth->user()->mfaEnabled()) {
    $auth->mfa()->verifyTotp($code);
}

// Issue an API token (opaque; only its hash is stored)
$token = $auth->tokens()->issue($user, scopes: ['posts:write'], ttl: 3600);
// -> return $token->plaintext() to the client exactly once

// Authorize an action, object-level
$this->authorize('update', $post);   // delegates to Policy; denies by default
```

Secure defaults are implicit: hashing parameters, token entropy, constant-time comparison, cookie flags, and deny-by-default policy all apply without configuration.

## 9. Target interfaces

```php
interface Authenticator
{
    public function guard(string $name = null): Guard;
    public function user(): ?Identity;
    public function passwords(): PasswordHasher;
    public function tokens(): TokenService;
    public function mfa(): MfaService;
}

interface Guard
{
    public function attempt(string $id, string $secret): Identity;   // throws on failure/lockout
    public function check(): bool;
    public function logout(): void;
}

interface PasswordHasher
{
    public function hash(string $plain): string;                     // argon2id + pepper
    public function verify(string $plain, string $hash): bool;       // constant-time
    public function needsRehash(string $hash): bool;
}

interface TokenService
{
    public function issue(Identity $who, array $scopes = [], int $ttl = 3600): IssuedToken;
    public function resolve(string $plaintext): ?TokenClaims;        // looks up by HMAC hash
    public function revoke(string $tokenId): void;                   // immediate
}

interface Policy
{
    public function allows(Identity $who, string $action, object $resource): bool;  // deny by default
}

interface Crypto
{
    public function encrypt(string $plaintext, string $context = ''): string;   // AEAD
    public function decrypt(string $ciphertext, string $context = ''): string;
    public function sign(string $message): string;                              // Ed25519
    public function verify(string $message, string $signature): bool;
    public function hmac(string $message): string;
}
```

## 10. Phased delivery

Aligns with the security spec phases [R2].

| Phase | Outcome |
|---|---|
| **A1** | `Crypto` module + `KeyRing` (libsodium, rotation); `PasswordHasher` (argon2id + pepper). |
| **A2** | `TokenService` (opaque, hashed at rest, scopes, revocation, refresh rotation). |
| **A3** | Guards (session, bearer, api-key); throttling, lockout, user-enumeration hardening. |
| **A4** | `Policy` layer (deny-by-default, RBAC/ABAC, object-level checks). |
| **A5** | MFA (TOTP, WebAuthn/passkeys); recovery codes; OAuth 2.1 / OIDC adapters. |

## Definition of Done

- [ ] No custom cryptographic algorithm anywhere; all crypto goes through the libsodium-backed `Crypto` module.
- [ ] Passwords: argon2id + pepper; automatic rehash; verified constant-time.
- [ ] Tokens: opaque, ≥256-bit entropy, stored only as HMAC hash, immediate revocation, refresh rotation with reuse detection.
- [ ] A full database dump yields no usable password, token, or readable PII (tested — security suite [R3]).
- [ ] Authorization deny-by-default with object-level checks; identical for web and API.
- [ ] Throttling, lockout, and uniform timing defeat brute force and user enumeration.
- [ ] Keys are versioned and rotatable; master keys never in repo or database.
- [ ] MFA available; recovery codes hashed.

## Open decisions

- **Pepper / master-key storage.** Environment variable (baseline) vs managed KMS/HSM (recommended for production). *Default:* env baseline, KMS adapter provided.
- **MFA priority.** TOTP first vs WebAuthn/passkeys first. *Default:* TOTP first (lower integration cost), passkeys in A5.
- **OAuth/OIDC.** Ship a provider, a client, or both. *Default:* client/consumer first; provider later.

## References

- [R1]: ../AGENTS.md#25-error-handling--security "Engineering standard — security rules"
- [R2]: ./security-and-api-spec.md "Security & REST API specification (threat model, phases, ASVS)"
- [R3]: ./testing.md#3-security-test-suite "Security test suite (leaked-data-unusable, auth tests)"
