---
id: spec.security-and-api
title: Security Hardening & Secure REST API — Technical Specification
slug: /spec/security-and-api
category: Specification
since: 1.0.0
status: draft
---

[Docs](./README.md) / [Specification](./README.md) / **Security & REST API**

# Security Hardening & Secure REST API — Technical Specification

This document is a design target, not a description of completed 1.0 features. Spider 1.0 makes no OWASP ASVS level claim. Passages describing the "current" implementation below refer to the code before the framework's 1.0 changes; consult the API and architecture guides for shipped behavior.

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![scope](https://img.shields.io/badge/scope-core%20rewrite-b91c1c)

This specification defines two coupled programs of work: **(I)** a secure REST API server built on Spider, and **(II)** an enterprise-grade, defense-in-depth security posture for the entire framework. A full rewrite of the core is in scope where it removes whole classes of vulnerabilities. Requirements use RFC 2119 keywords (**MUST**, **SHOULD**, **MAY**).

## On this page

- [Goal & non-goals](#0-goal--non-goals)
- [Standards we align to](#1-standards-we-align-to)
- [Security principles](#2-security-principles)
- [Threat model](#3-threat-model)
- [Part I — Secure REST API server](#part-i--secure-rest-api-server)
- [Part II — Enterprise security program](#part-ii--enterprise-security-program)
- [Phased delivery](#phased-delivery)
- [Definition of Done](#definition-of-done)
- [Open decisions](#open-decisions)
- [References](#references)

---

## 0. Goal & non-goals

**Goal.** Make Spider a *security reference*: an application framework that is secure by design and secure by default, whose residual risk is measured against a public standard, and whose blast radius on compromise is small and quickly detected.

**Non-goal: "invulnerable to everything."** Absolute invulnerability is not achievable by any system and is not an engineering target. Claiming it is a red flag, not a badge. We replace it with a stronger, testable definition:

1. **Eliminate known vulnerability classes by design** — the architecture makes the OWASP Top 10 and API Top 10 categories structurally hard to introduce.
2. **Measure residual risk** — the target is to verify future releases against OWASP ASVS (L2, and L3 for sensitive deployments).
3. **Assume breach** — least privilege and isolation keep a single failure from becoming total compromise.
4. **Detect and respond fast** — security-relevant events are logged, correlated, and alertable.

If a control cannot be tested or measured, it is not part of this spec.

## 1. Standards we align to

| Standard | Use in this project |
|---|---|
| OWASP ASVS 4.x | Future verification checklist and acceptance criteria (L2 target, L3 for sensitive deployments) |
| OWASP Top 10 (2021) | Web vulnerability classes to design out |
| OWASP API Security Top 10 (2023) | API-specific classes — BOLA/BFLA, etc. |
| OWASP SAMM | Program maturity model for the security SDLC |
| NIST SSDF (SP 800-218) | Secure software development practices |
| CWE Top 25 | Weakness taxonomy for code review and SAST |
| SLSA | Supply-chain integrity levels for releases |
| RFC 7807 | `application/problem+json` error format |
| RFC 6750 / 7519 | Bearer tokens / JWT (used with the pitfalls in [II.4](#ii4-authentication-authorization-sessions-tokens)) |

## 2. Security principles

These principles are binding architectural constraints, not aspirations.

- **Secure by default.** The safe configuration is the one you get without opting in. Insecurity is explicit and reviewed.
- **Defense in depth.** No single control is trusted alone; controls overlap so one failure is not fatal.
- **Least privilege & capability access.** Components receive the narrowest authority they need — no ambient global powers.
- **Fail closed.** On error or ambiguity, deny: routes, authorization, CORS, file access, deserialization.
- **Complete mediation.** Every access to a protected resource passes a single, central enforcement point.
- **Minimize attack surface.** Fewer features exposed, fewer dependencies, smaller trusted computing base.
- **No global mutable state.** Removes an entire family of bugs and makes behavior testable (ref. audit F-07).
- **Everything crossing a trust boundary is validated and canonicalized before use.**

## 3. Threat model

Two subjects: the **framework** (shipped to other developers) and a **reference application** built on it.

**Assets.** User credentials and sessions; API tokens and signing keys; application data (incl. PII); configuration secrets; the integrity of the request/response pipeline; the release artifacts themselves.

**Adversaries.** Unauthenticated internet attacker; authenticated-but-malicious user (privilege escalation, BOLA/IDOR); network man-in-the-middle; malicious or compromised dependency (supply chain); malicious plugin author; insider with repository access.

**Trust boundaries.** Client ↔ server; browser session ↔ API token contexts; application ↔ database; application ↔ outbound HTTP (SSRF surface); core ↔ plugins; build system ↔ published package.

**STRIDE coverage.** Spoofing → [auth](#ii4-authentication-authorization-sessions-tokens); Tampering → input validation, signed tokens, integrity logging; Repudiation → [audit log](#ii7-observability--detection); Information disclosure → output encoding, secret handling, error hygiene; Denial of service → [rate limiting, ReDoS, size limits](#ii3-input-output--data-security); Elevation of privilege → [authorization](#ii4-authentication-authorization-sessions-tokens), least privilege, capability access.

---

## Part I — Secure REST API server

The API runs on a **dedicated pipeline**, separate from the web (browser) pipeline. The web pipeline keeps sessions, CSRF, CSP, and the HTML layout; the API pipeline is stateless, token-authenticated, emits JSON, and carries none of the browser-oriented middleware.

### I.1 Request abstraction

The current `Request` exposes only method, path, and `$_GET` (audit F-09). The API **MUST** have a typed, immutable request able to read structured input.

- **MUST** provide `getBody(): string`, `json(): array`, `header(string): ?string`, `bearerToken(): ?string`, `query()`, and route parameters.
- **MUST** enforce a maximum body size and reject oversized or malformed payloads with `413`/`400` before parsing.
- **MUST** parse JSON with depth and size limits; **MUST NOT** `unserialize()` untrusted input.
- **SHOULD** adopt a PSR-7-shaped interface for ecosystem interop.

### I.2 API pipeline

- **MUST** be assembled independently from the web pipeline (own middleware stack, own error renderer).
- **MUST NOT** apply CSRF or CSP to token-authenticated API routes (CSRF is a cookie/session control; ref. `CsrfMiddleware::$except`).
- **MUST** set API-appropriate headers: `X-Content-Type-Options: nosniff`, `Cache-Control: no-store` on sensitive responses, and CORS per [I.7](#i7-cors).

### I.3 Authentication

- **MUST** support token auth (opaque tokens or JWT — see [Open decisions](#open-decisions)).
- Tokens **MUST** be stored hashed at rest and compared in constant time (`hash_equals`).
- **MUST** return `401` with `WWW-Authenticate` on missing/invalid credentials; **MUST NOT** reveal whether a token exists.
- **MUST** support token expiry and revocation; **SHOULD** support scopes and short-lived access + refresh.
- If JWT: **MUST** pin the algorithm allow-list (reject `none`), validate `exp`/`iss`/`aud`, and support key rotation.

### I.4 Authorization

- **MUST** be deny-by-default through a single central policy layer (complete mediation).
- **MUST** enforce **object-level** authorization on every resource access — this is the primary defense against BOLA/IDOR, the #1 API risk. Never trust an ID from the client without an ownership/permission check.
- **MUST** enforce function-level access (BFLA): role/permission checks on privileged endpoints.

### I.5 Input validation & serialization

- **MUST** validate every request body against an explicit schema/DTO: required fields, types, ranges, formats. Allow-list, never deny-list. Canonicalize before validating.
- **MUST** reject invalid input with `422` and a machine-readable error body ([I.6](#i6-errors-as-json)).
- **MUST** protect against mass assignment: only explicitly permitted fields reach persistence (ref. `Query::insert()` accepting arbitrary arrays).
- **MUST** encode output as JSON with safe flags; **MUST NOT** reflect unvalidated input into responses.

### I.6 Errors as JSON (RFC 7807)

- API errors **MUST** be `application/problem+json` (`type`, `title`, `status`, `detail`, `instance`), not HTML/text (the current `ErrorMiddleware` renders text/templates).
- **MUST NOT** leak stack traces, SQL, or internal messages; detail goes to the audit log, a generic message goes to the client (the connection layer already rethrows generic messages — extend this to the API renderer).

### I.7 CORS

- **MUST** implement a strict CORS middleware: explicit origin allow-list; **MUST NOT** combine `Access-Control-Allow-Origin: *` with credentials; correct preflight handling.

### I.8 Rate limiting, throttling, abuse

- **MUST** rate-limit per identity and per route (token bucket or sliding window), returning `429` with `Retry-After`.
- **MUST** apply stricter limits and lockout/backoff on authentication endpoints (credential stuffing / brute force).
- **SHOULD** support idempotency keys for unsafe methods.

### I.9 Routing: groups, versioning, per-route middleware

- **MUST** support route groups with a shared prefix (`/api/v1`) and per-route/per-group middleware — so auth applies to protected endpoints only.
- **SHOULD** support explicit API versioning and a deprecation policy.

### I.10 Target interfaces (sketch)

```php
interface ServerRequestInterface            // typed, immutable
{
    public function method(): string;
    public function header(string $name): ?string;
    public function bearerToken(): ?string;
    public function json(int $maxDepth = 32): array;   // size/depth-limited
    public function input(string $key, mixed $default = null): mixed;
    public function routeParams(): array;
}

interface TokenGuard                          // authentication
{
    public function authenticate(ServerRequestInterface $r): ?Identity; // null => 401
}

interface Policy                              // authorization, deny-by-default
{
    public function allows(?Identity $who, string $action, object $resource): bool;
}

interface Validator                           // input validation
{
    /** @return array validated data */
    public function validate(array $input, array $schema): array;         // throws ValidationException(422)
}

final class ProblemDetails                     // RFC 7807 response body
{
    public function __construct(
        public readonly int $status,
        public readonly string $title,
        public readonly ?string $detail = null,
        public readonly ?string $type = null,
    ) {}
}

interface RateLimiter
{
    public function hit(string $key, int $limit, int $windowSeconds): Decision; // 429 + Retry-After
}
```

---

## Part II — Enterprise security program

### II.1 Secure SDLC (SSDF / SAMM)

- **MUST** threat-model each non-trivial feature (STRIDE) before implementation.
- **Target:** treat relevant ASVS controls as acceptance criteria on every change after the verification program is in place.
- **MUST** run a security-focused review on every pull request (dedicated checklist; a security-review agent is recommended for high-risk changes).
- **MUST** publish `SECURITY.md` with a coordinated disclosure process and security contact; **SHOULD** run a bug bounty once stable.

### II.2 Core hardening from the rewrite

The rewrite pays for itself by making insecurity structurally difficult.

- **Remove global mutable state** — replace the static `DB` facade and `$GLOBALS`-based `Nonce` with container-scoped services (ref. F-07).
- **Fail-closed defaults** across routing, authorization, CORS, and file serving.
- **Typed, immutable value objects** for security-sensitive data: identifiers, tokens, file paths, URLs — never raw strings across boundaries.
- **Separate static serving from PHP execution** — the pre-1.0 `StaticFileServer` executed resolved `*.php` files. Static assets must be served as bytes; code runs only through explicit routes.
- **Central typed configuration** with secret handling: config from environment, secrets never in the repo or logs (ref. F-02).

### II.3 Input, output & data security

- **SQL:** parameterize values (already) **and** allow-list/quote identifiers — close the identifier-injection gap (ref. F-06). Forbid raw user-controlled SQL strings.
- **Mass assignment:** explicit fillable/guarded fields at the persistence boundary.
- **File uploads:** validate real content type, cap size, store outside the web root, and never make uploads executable.
- **Deserialization:** JSON only; never `unserialize()` untrusted data.
- **SSRF:** outbound HTTP goes through an allow-list; block link-local and private ranges by default.
- **ReDoS:** audit every regex on the request path (router pattern compilation, Markdown, config) for catastrophic backtracking; add timeouts/limits.
- **Path traversal:** keep and fuzz-test `SafePath`; canonicalize before boundary checks.

### II.4 Authentication, authorization, sessions, tokens

- **Passwords:** hash with `argon2id` (or `bcrypt`); **MUST** support account lockout/backoff and credential-stuffing defenses; provide MFA hooks.
- **Sessions:** secure cookie flags (already), rotate ID on privilege change (already), enforce idle + absolute timeouts, offer a server-side store, prevent fixation.
- **Tokens:** hashed at rest, scoped, revocable, short-lived + refresh; JWT only with an algorithm allow-list and full claim validation.
- **Authorization:** one central, deny-by-default policy layer enforced consistently for web and API; object-level checks everywhere.
- **Constant-time comparison** for all secrets (already used for CSRF).

### II.5 Transport & headers

- **MUST** enforce TLS and emit HSTS; redirect HTTP → HTTPS.
- **MUST** ship a strict CSP with per-request nonce (already present — tighten `unsafe-inline`), plus `Referrer-Policy`, `Permissions-Policy`, `X-Content-Type-Options`, and cross-origin isolation headers (`COOP`/`COEP`/`CORP`) where applicable.
- **MUST** set `Cache-Control: no-store` on sensitive responses.

### II.6 Cryptography & secrets

- **MUST** centralize crypto behind one module built on libsodium (AEAD encryption, signing); no hand-rolled crypto.
- **MUST** use a CSPRNG (`random_bytes` — already) for all tokens, nonces, salts.
- **MUST** support key management and rotation (envelope encryption for data at rest).
- **MUST** keep secrets out of logs — before the 1.0 logging changes, DEBUG output included SQL and parameters. Production logging must scrub parameters and default to WARNING+.

### II.7 Observability & detection

- **MUST** maintain a structured **security audit log** separate from the application log: authentication events, authorization denials, token issuance/revocation, admin actions.
- **MUST** attach a correlation/request ID to every request and log line.
- **MUST** scrub PII and secrets from all logs.
- **SHOULD** make the audit log append-only / tamper-evident and provide alerting hooks; **MUST** maintain an incident-response runbook.

### II.8 Supply chain

- **MUST** commit `composer.lock`, pin dependencies, and run `composer audit` in CI.
- **MUST** minimize dependencies and review new ones for maintenance and provenance.
- **SHOULD** generate an SBOM (CycloneDX), sign release tags/artifacts, and target SLSA build provenance.
- **SHOULD** enable automated dependency and secret scanning (e.g., gitleaks) on every push.

### II.9 Verification & assurance

- **Target:** map ASVS controls to executable tests and ship abuse-case and security-regression tests before making any ASVS level claim.
- **MUST** gate CI on SAST (Psalm/PHPStan security rules, semgrep), secret scanning, and dependency audit.
- **SHOULD** run DAST against the reference app and fuzz the parsers (router, Markdown, config, JSON).
- **SHOULD** schedule periodic third-party penetration tests before major releases.

---

## Phased delivery

Security work maps onto the core rewrite in ordered, independently valuable phases. A future verification program targets **ASVS L2**; sensitive deployments may target **L3**. Neither level is claimed for Spider 1.0.

| Phase | Theme | Key outcomes |
|---|---|---|
| **S0** | Foundations & known fixes | Remove global state; fail-closed defaults; secrets to env; fix F-02/F-03; separate static from PHP exec (F-08). |
| **S1** | Input/output core | Typed request; validation layer; output encoding; SQL identifier allow-list (F-06); upload & deserialization safety. |
| **S2** | Identity & access | Token auth, session lifecycle, central deny-by-default policy layer with object-level checks. |
| **S3** | Edge & abuse | TLS/HSTS, hardened headers, strict CORS, rate limiting, ReDoS/size limits. |
| **S4** | Crypto, secrets, detection | libsodium crypto module, key rotation, security audit log, correlation IDs, alerting. |
| **S5** | Assurance & supply chain | ASVS test suite, SAST/DAST/secret-scan/fuzzing gates, SBOM, signed releases, pen-test, bug bounty. |

The secure REST API server ([Part I](#part-i--secure-rest-api-server)) is delivered across S1–S3.

## Definition of Done

A release claims "security-hardened" only when all hold:

- [ ] Future target: ASVS L2 controls verified by a complete assessment; L3 where the deployment requires it.
- [ ] No global mutable state; static serving cannot execute code; secrets absent from repo and logs.
- [ ] Central deny-by-default authorization with object-level checks; token auth hardened.
- [ ] SQL identifiers allow-listed; mass assignment, upload, deserialization, and SSRF controls in place.
- [ ] TLS/HSTS, hardened headers, strict CORS, and rate limiting enforced.
- [ ] Security audit log with correlation IDs; PII/secret scrubbing; IR runbook exists.
- [ ] CI gates green: SAST, secret scan, dependency audit; `composer.lock` committed; release signed.
- [ ] `SECURITY.md` and coordinated disclosure process published.

## Open decisions

These require an explicit choice before S2/S5; defaults are proposed.

- **ASVS target level for a future assessment.** L2 is proposed, with L3 for sensitive deployments. Spider 1.0 makes no level claim.
- **Token model.** Opaque tokens + server-side introspection (simpler, revocable) **vs** JWT (stateless, but revocation and key handling are harder). *Default:* opaque tokens; JWT as an opt-in adapter.
- **Multi-tenancy & data-at-rest encryption.** In scope? Drives tenant isolation and envelope encryption. *Default:* out of scope until a tenant requirement exists.
- **Compliance targets.** GDPR / SOC 2 / ISO 27001 / PCI-DSS — none assumed unless a deployment requires them.

## References

- [R1]: ./plugin-architecture.md "Plugin system architecture RFC (trust boundary: core ↔ plugins)"
- [R4]: ./_TEMPLATE.md "Canonical documentation page template"
