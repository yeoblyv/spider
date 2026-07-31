---
id: plan.execution
title: Execution Plan — From Here to 1.0
slug: /plan/execution
category: Planning
since: 1.0.0
status: draft
---

[Docs](./README.md) / [Planning](./README.md) / **Execution Plan**

# Execution Plan — From Here to 1.0

![status](https://img.shields.io/badge/status-living%20document-5b4fe0)
![shape](https://img.shields.io/badge/plan-linear%20%C2%B7%20start%E2%86%92finish-2ea44f)

This is the **ordered, step-by-step path** from today's codebase to a published 1.0 release. Where [`roadmap.md`][R6] answers *what* and *why* (by capability area), this document answers *when* and *in what order* — literally where to start and where to finish. Work one stage at a time; do not begin a stage until the previous stage's exit criteria are met.

## On this page

- [Where we are today](#where-we-are-today)
- [The documentation set](#the-documentation-set)
- [How the plan works](#how-the-plan-works)
- [Stage 0 — Foundations & safety](#stage-0--foundations--safety)
- [Stage 1 — Quality harness](#stage-1--quality-harness)
- [Stage 2 — Core rewrite](#stage-2--core-rewrite)
- [Stage 3 — Persistence](#stage-3--persistence)
- [Stage 4 — Security & auth foundations](#stage-4--security--auth-foundations)
- [Stage 5 — REST API layer](#stage-5--rest-api-layer)
- [Stage 6 — Runtime, observability & CLI](#stage-6--runtime-observability--cli)
- [Stage 7 — Application subsystems](#stage-7--application-subsystems)
- [Stage 8 — Community & release readiness](#stage-8--community--release-readiness)
- [Stage 9 — 1.0 release](#stage-9--10-release)
- [The one-line summary](#the-one-line-summary)
- [References](#references)

---

## Where we are today

The design is thorough; the code is not yet started. We have an audited legacy core, a comment-clean codebase, and a full set of specifications ([security][R1], [testing][R2], [auth][R3], [plugins][R4], [standards][R5], [capability register][R6]). The transition ahead is from *specification* to *implementation*, executed in the order below.

## The documentation set

Structure of all project documents. Fill the "to write" items at the stage noted.

| Document | Purpose | Status | Fill at |
|---|---|---|---|
| `AGENTS.md` | Engineering & documentation standard | ✅ exists | — |
| `docs/README.md` | Documentation home & sidebar | ✅ exists | — |
| `docs/reference-index.md` | ID → path registry | ✅ exists | — |
| `docs/_TEMPLATE.md` | Canonical page template | ✅ exists | — |
| `docs/roadmap.md` | Capability register (by area) | ✅ exists | — |
| `docs/execution-plan.md` | This step-by-step plan | ✅ exists | — |
| `docs/plugin-architecture.md` | Plugin RFC | ✅ exists | — |
| `docs/security-and-api-spec.md` | Security & REST API spec | ✅ exists | — |
| `docs/testing.md` | Testing strategy | ✅ exists | — |
| `docs/auth-toolkit-spec.md` | Auth toolkit spec | ✅ exists | — |
| `README.md` (repo root) | Project front door | ⬜ to write | Stage 0 |
| `LICENSE` | Open-source license | ⬜ to write | Stage 0 |
| `SECURITY.md` | Vulnerability disclosure | ⬜ to write | Stage 0 |
| `.well-known/security.txt` | RFC 9116 contact | ⬜ to write | Stage 0 |
| `CONTRIBUTING.md` | Human contributor guide | ⬜ to write | Stage 0 |
| `CODE_OF_CONDUCT.md` | Community conduct | ⬜ to write | Stage 0 |
| `CHANGELOG.md` | Release history | ⬜ to write | Stage 0 |
| `docs/adr/*` | Architecture Decision Records | ⬜ to write | Stage 2+ (as decisions land) |
| `docs/getting-started/*` | Introduction, Installation | ⬜ to write | Stage 8 |
| `docs/architecture/*` | Kernel, Container, Routing, … | ⬜ to write | alongside each stage |
| `docs/api/*` | Per-symbol reference | ⬜ to write | alongside each stage |
| `GOVERNANCE.md`, `UPGRADING.md` | Governance & upgrade guides | ⬜ to write | Stage 8 |

## How the plan works

- **Stages are sequential.** Each has a **Goal**, ordered **Steps**, an **Entry** condition, an **Exit** (Definition of Done), and the spec that governs it.
- **Decision gates** are called out explicitly; a gated decision **MUST** be recorded as an ADR before dependent work begins.
- **Every stage ships tested code** per [testing gates][R2] — nothing is "done" without tests and green CI.
- Milestones: Stages 0–6 reach **Enterprise-ready**; Stages 7–8 reach **Community-ready**; Stage 9 is the **1.0 release**.

---

## Stage 0 — Foundations & safety

**Goal.** Make the repository safe, portable, and presentable before any feature work.

**Steps.**

1. `git init`; add `.gitignore` (vendor, logs, config with secrets, caches) and `.gitattributes` (`* text=auto eol=lf`).
2. Rotate the exposed DB password; move secrets to `.env`; commit only `.env.example` (fixes F-02).
3. Fix directory case `HTTP` → `Http`, `MVC` → `Mvc` to match namespaces (fixes F-01 — the Linux boot blocker).
4. Introduce `dev`/`prod` environments; set production log level to WARNING and stop logging SQL parameters (fixes F-03).
5. Separate static serving from PHP execution so uploads can never run as code (fixes F-08).
6. Write the baseline repo documents: root `README.md`, `LICENSE`, `SECURITY.md`, `.well-known/security.txt`, `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, `CHANGELOG.md`.

**Entry.** Current repository.
**Exit.** Repo boots identically on Linux (case-sensitive), macOS, and Windows; `.gitattributes` enforces LF; no secrets in history; dangling doc links resolved.
**Governed by.** [Security spec §II.2][R1], [roadmap §10][R6], [AGENTS §2.8][R7].

## Stage 1 — Quality harness

**Goal.** Make the codebase testable, typed, and gated before growing it.

**Steps.**

1. Add `composer.json`: PSR-4 autoload, `php >= 8.2`, metadata, SemVer; drop the empty-prefix autoloader.
2. Add `declare(strict_types=1)` to every file; adopt php-cs-fixer (PSR-12).
3. Stand up PHPStan/Psalm (level 6+) and a PHPUnit skeleton with the suites from [testing][R2].
4. Wire CI (GitHub Actions): lint → static analysis → tests → coverage → mutation, across an **OS × PHP matrix** (`ubuntu-latest`, `macos-latest`, `windows-latest` × 8.2, 8.3).

**Entry.** Stage 0 complete.
**Exit.** CI is green on all three operating systems and enforces every gate on an (initially small) suite.
**Governed by.** [AGENTS §2.7][R5], [testing §8][R2].

## Stage 2 — Core rewrite

**Goal.** A clean, PSR-aligned kernel with no global state.

**Decision gate.** Choose the **execution model** — PHP-FPM vs worker runtime (RoadRunner/FrankenPHP/Swoole). Record as ADR-0001. It constrains everything below. Cross-platform support is a selection criterion: Swoole does not target Windows, so a Windows-supported runtime (RoadRunner/FrankenPHP) or a documented FPM fallback is required.

**Steps.**

1. Container → PSR-11, with autowiring, tagged and contextual bindings.
2. Request/Response → PSR-7; middleware → PSR-15; router with groups, versioning, and per-route middleware.
3. Remove global mutable state: the static `DB` facade and `$GLOBALS`-based `Nonce` become container services (fixes F-07).
4. Logger → PSR-3; add a PSR-20 clock and inject it wherever time is used.
5. Harden the query builder: identifier allow-listing (fixes F-06), values stay parameterized.

**Entry.** Stage 1 complete.
**Exit.** Core (routing, container, HTTP, query) ≥ 70 % covered; no global state; PSR-11/3/7/15/20 in place.
**Governed by.** [PSR status][R5], [security §II.2][R1].

## Stage 3 — Persistence

**Goal.** A safe, expressive data layer with reproducible schema.

**Decision gate.** Resolve **multi-tenancy** (ADR-0002) and **data-mapper vs active-record** (ADR-0003) — both shape the schema and the auth tables.

**Steps.**

1. Migration system (versioned up/down, status) + seeding.
2. Query builder: pagination, joins, aggregates.
3. First-class transaction API (closure with auto-rollback); multiple named connections.

**Entry.** Stage 2 complete.
**Exit.** Migrations run forward/back; data layer tested incl. identifier-injection cases.
**Governed by.** [roadmap §2][R6].

## Stage 4 — Security & auth foundations

**Goal.** Reference-grade authentication and authorization primitives.

**Steps.**

1. `Crypto` module (libsodium) + `KeyRing` with versioned, rotatable keys.
2. `PasswordHasher` (argon2id + pepper); `TokenService` (opaque, hashed at rest, scopes, revocation, refresh rotation).
3. Guards (session, bearer, api-key); throttling, lockout, user-enumeration hardening.
4. `Policy` layer: deny-by-default, object-level (anti-BOLA) and function-level (anti-BFLA) checks.

**Entry.** Stage 3 complete.
**Exit.** A full DB dump yields no usable password/token/PII (proven by the security suite); auth phases A1–A4 done.
**Governed by.** [Auth spec][R3], [security §II.4][R1].

## Stage 5 — REST API layer

**Goal.** A secure, stateless API on its own pipeline.

**Steps.**

1. Dedicated API pipeline (no CSRF/CSP/layout); token auth from Stage 4.
2. Validation subsystem (declarative rules, `422`).
3. RFC 7807 JSON errors; strict CORS; rate limiting (`429` + `Retry-After`).

**Entry.** Stage 4 complete.
**Exit.** API security tests pass (authz, injection, CORS, rate limit, error hygiene); security phases S1–S3 done.
**Governed by.** [Security spec Part I][R1].

## Stage 6 — Runtime, observability & CLI

**Goal.** Production performance, visibility, and developer tooling.

**Steps.**

1. Caching: route cache, config cache, compiled container; PSR-6/16 with pluggable backends.
2. Observability: health/readiness endpoints, OpenTelemetry metrics + tracing, correlation IDs, error tracking.
3. `spider` console: command framework, generators, scheduler, cache/maintenance commands.

**Entry.** Stage 5 complete.
**Exit.** Cold-start overhead within budget; health + traces work end to end; CLI generators usable. **Enterprise-ready milestone reached.**
**Governed by.** [roadmap §1, §4, §6][R6].

## Stage 7 — Application subsystems

**Goal.** The batteries a real application expects.

**Steps.**

1. Backend adapters for cache/session/queue/rate-limit (in-memory/file/Redis/DB).
2. Background jobs & queues (retries, dead-letter) + scheduler wiring.
3. i18n/l10n, mailer/notifications, filesystem abstraction (local + S3).

**Entry.** Stage 6 complete.
**Exit.** Multi-server scaling works (shared stores); async jobs run reliably.
**Governed by.** [roadmap §3, §5, §7][R6].

## Stage 8 — Community & release readiness

**Goal.** Make Spider adoptable and contributable.

**Steps.**

1. Write the remaining docs: Getting Started, Architecture pages, the `docs/api/` reference (every public function), plugin authoring tutorial + skeleton repo.
2. Governance: `GOVERNANCE.md`, formal RFC process, deprecation/LTS policy, `UPGRADING.md`, DCO/CLA, issue/PR templates.
3. Data governance & compliance building blocks (PII classification, GDPR helpers).
4. Security phases S4–S5 (audit log, crypto/secrets, supply chain, ASVS suite, pen-test); auth A5 (MFA/passkeys).

**Entry.** Stage 7 complete.
**Exit.** Docs site complete; governance published; ASVS suite green; external pen-test passed. **Community-ready milestone reached.**
**Governed by.** [security §II.1, §II.7–II.9][R1], [plugin RFC §3][R4].

## Stage 9 — 1.0 release

**Goal.** Ship it.

**Steps.**

1. Freeze the public API; finalize `CHANGELOG.md`.
2. Generate an SBOM; sign the release; tag `v1.0.0` (SemVer).
3. Publish to Packagist; publish the docs site; announce.

**Entry.** Stage 8 complete.
**Exit.** `v1.0.0` is installable via `composer require`, signed, documented, and public.
**Governed by.** [security §II.8][R1], [roadmap milestones][R6].

## The one-line summary

**Start:** Stage 0, step 1 — `git init` and remove secrets from the repo.
**Finish:** Stage 9 — a signed, documented `v1.0.0` published to Packagist.

Everything between is nine ordered stages: **safety → quality harness → core → persistence → auth → API → runtime/CLI → subsystems → community → release.** Enterprise-ready at the end of Stage 6; community-ready at the end of Stage 8.

## References

- [R1]: ./security-and-api-spec.md "Security Hardening & Secure REST API specification"
- [R2]: ./testing.md "Testing Strategy & Procedure"
- [R3]: ./auth-toolkit-spec.md "Authentication & Authorization Toolkit specification"
- [R4]: ./plugin-architecture.md "Plugin System Architecture RFC"
- [R5]: ../AGENTS.md "Engineering & Documentation Standard"
- [R6]: ./roadmap.md "Development Plan & Capability Register"
- [R7]: ../AGENTS.md#28-cross-platform-portability "AGENTS §2.8 — Cross-platform portability"
