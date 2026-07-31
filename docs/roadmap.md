---
id: plan.roadmap
title: Development Plan & Capability Register
slug: /plan/roadmap
category: Planning
since: 1.0.0
status: draft
---

[Docs](./README.md) / [Planning](./README.md) / **Roadmap**

# Development Plan & Capability Register

![status](https://img.shields.io/badge/status-living%20document-5b4fe0)
![milestones](https://img.shields.io/badge/milestones-enterprise%20%2F%20community%20%2F%201.x-2ea44f)

This is the single living plan for Spider. It records, per capability area, **what exists today**, **what is missing**, **what it should become**, and the **requirements** to get there. It supersedes the PDF roadmaps as the authoritative source and links to the detailed specifications through the citation system. Requirements use RFC 2119 keywords (**MUST**, **SHOULD**, **MAY**).

## On this page

- [How to read this](#how-to-read-this)
- [Capability matrix](#capability-matrix)
- [1. Runtime & performance](#1-runtime--performance)
- [2. Persistence](#2-persistence)
- [3. Background work](#3-background-work)
- [4. CLI & console](#4-cli--console)
- [5. Application subsystems](#5-application-subsystems)
- [6. Observability](#6-observability)
- [7. Data governance & compliance](#7-data-governance--compliance)
- [8. Release engineering & governance](#8-release-engineering--governance)
- [9. Compatibility & DI maturity](#9-compatibility--di-maturity)
- [10. Loose ends](#10-loose-ends)
- [Milestones](#milestones)
- [References](#references)

---

## How to read this

Each area is described with four fields:

- **Have** — what exists in the code today.
- **Missing** — the gap.
- **Target** — what it should become at 1.0.
- **Requirements** — the actionable work (normative).

**Status** legend: `none` (nothing yet) · `partial` (some code) · `spec'd` (design exists, see linked spec) · `done`.
**Priority** legend: `P0` blocker · `P1` enterprise-critical · `P2` community/completeness · `P3` later/optional.
**Milestone** legend: **E** enterprise-ready · **C** community-ready (1.0) · **1.x** post-1.0.

## Capability matrix

| # | Area | Status | Priority | Milestone |
|---|---|---|---|---|
| 1 | Runtime & performance (cache, execution model) | none | P1 | E |
| 2 | Persistence (migrations, query builder, tx) | partial | P1 | E |
| 3 | Background work (queues, scheduler) | none | P2 | C |
| 4 | CLI & console | none | P1 | E |
| 5 | Application subsystems (validation, i18n, mail, fs, adapters) | partial | P1–P2 | E/C |
| 6 | Observability (metrics, tracing, health, dev tools) | partial | P1 | E |
| 7 | Data governance & compliance | none | P2 | C |
| 8 | Release engineering & governance | none | P2 | C |
| 9 | Compatibility & DI maturity | partial | P1 | E |
| 10 | Loose ends (open decisions, audit fixes, PSR) | partial | P0 | E |

Security, testing, auth, plugins, and documentation standards are already specified in depth: see [R1], [R2], [R3], [R4], [R5]. This document covers what those do **not**.

---

## 1. Runtime & performance

**Have.** Static file serving with ETag/304; per-request middleware pipeline; no caching of framework artifacts.

**Missing.** Any caching layer; container compilation; a defined execution model; performance budgets.

**Target.** Sub-millisecond framework overhead per request; a compiled, cached bootstrap in production; a clear, documented concurrency model.

**Requirements.**

- **MUST** add cache layers for routes, configuration, and the compiled container; caching **MUST** be transparent in production and off in development.
- **MUST** adopt PSR-6/PSR-16 for the cache contract with pluggable backends (in-memory, file, Redis).
- **MUST** decide and document the execution model: classic PHP-FPM (shared-nothing) vs a long-running worker runtime (RoadRunner / FrankenPHP / Swoole). This decision constrains global-state rules and object lifecycles and **MUST** be made before the persistence and auth work lands.
- **SHOULD** define performance budgets and a benchmark suite (ties to [testing][R2]).

**Priority** P1 · **Milestone** E.

## 2. Persistence

**Have.** A thin PDO-backed query builder (values parameterized; identifiers not — audit F-06) and a MySQL connection; transactions exist on the connection but are not exposed as an ergonomic API.

**Missing.** Migrations, seeding, pagination, joins/aggregates/subqueries, multiple connections, read/write splitting, a persistence pattern decision.

**Target.** A safe, expressive data layer with reproducible schema management and a documented mapping pattern.

**Requirements.**

- **MUST** provide a migration system (versioned up/down, status, transactional where supported) and database seeding. `MigrationRegistry` is already referenced by the plugin RFC [R4].
- **MUST** extend the query builder with pagination, joins, aggregates, and identifier allow-listing (closes F-06); **MUST** keep values parameterized.
- **MUST** expose a first-class transaction API (closures with automatic rollback on exception) and support multiple named connections.
- **SHOULD** decide data-mapper vs active-record and document it.

**Priority** P1 · **Milestone** E.

## 3. Background work

**Have.** Nothing — all work is synchronous within the request.

**Missing.** Queues, workers, a job abstraction, retries/backoff, dead-letter handling, a task scheduler.

**Target.** Reliable asynchronous processing and scheduled tasks with pluggable backends.

**Requirements.**

- **MUST** provide a queue abstraction with at least DB and Redis drivers, worker processes, retry with backoff, and a dead-letter path.
- **MUST** provide a scheduler (cron-like) driven by the CLI ([§4](#4-cli--console)).
- **SHOULD** guarantee at-least-once delivery and support idempotent jobs.

**Priority** P2 · **Milestone** C.

## 4. CLI & console

**Have.** Nothing formal; the plugin RFC references generator commands but no console exists.

**Missing.** A console kernel, a command framework, generators, and the scheduler runner.

**Target.** A first-class `spider` console that is central to developer experience.

**Requirements.**

- **MUST** provide a console kernel with a command contract, argument/option parsing, and help output.
- **MUST** ship generators (`make:controller`, `make:plugin`, `make:migration`, …) and cache/maintenance commands (`route:cache`, `config:cache`, `plugin:list`).
- **MUST** run the scheduler and queue workers.

**Priority** P1 · **Milestone** E.

## 5. Application subsystems

**Have.** Output escaping in `View`; a `Validator` interface sketched in the API spec [R1]; secure sessions.

**Missing.** A full validation subsystem; internationalization; mail/notifications; a filesystem abstraction; pluggable backends for cache/session/queue/rate-limit stores.

**Target.** The batteries a real application expects, each behind a swappable interface.

**Requirements.**

- **Validation** — **MUST** be a dedicated subsystem: declarative rules, custom rules, structured error output (`422` + RFC 7807), and message localization.
- **i18n / l10n** — **MUST** provide translation, pluralization, locale and timezone handling.
- **Mail / notifications** — **SHOULD** provide a mailer abstraction and multi-channel notifications.
- **Filesystem** — **SHOULD** provide a storage abstraction (local + S3-compatible) used by uploads.
- **Backend adapters** — **MUST** provide swappable stores (in-memory / file / Redis / DB) for cache, session, queue, and rate-limiting so the framework scales across multiple servers.

**Priority** P1 (validation, adapters) / P2 (i18n, mail, fs) · **Milestone** E/C.

## 6. Observability

**Have.** Structured application logging; a security audit log is specified [R1].

**Missing.** Metrics, distributed tracing, health/readiness endpoints, error tracking, and developer debugging tools.

**Target.** A production system that is measurable and traceable, and a development experience that surfaces errors clearly.

**Requirements.**

- **MUST** expose health and readiness endpoints.
- **MUST** support metrics and distributed tracing via OpenTelemetry; **MUST** propagate a correlation/request ID across logs, traces, and the audit log.
- **SHOULD** integrate error tracking (e.g., Sentry) behind an interface.
- **SHOULD** provide a development error page with source context and an optional debug/profiler bar.

**Priority** P1 · **Milestone** E.

## 7. Data governance & compliance

**Have.** Encryption-at-rest and token/password hashing are specified in the auth spec [R3]; no data-lifecycle controls.

**Missing.** PII classification, GDPR controls (right-to-erasure, retention, consent), and a multi-tenancy isolation model.

**Target.** Defensible handling of personal and tenant data, with compliance controls available when a deployment needs them.

**Requirements.**

- **SHOULD** provide PII data classification and field-level encryption helpers (built on the auth crypto module [R3]).
- **SHOULD** provide GDPR building blocks: erasure, retention policies, and consent/audit trails.
- **MUST** resolve the multi-tenancy decision before persistence and auth are implemented — it dictates row-level isolation and key scoping.

**Priority** P2 (P0 for the multi-tenancy decision) · **Milestone** C.

## 8. Release engineering & governance

**Have.** SemVer, SLSA, signed releases, and `SECURITY.md` are named in the security work [R1]; no process yet.

**Missing.** A release process, deprecation/LTS policy, upgrade guides, a formal RFC process, a governance model, and contributor legal terms.

**Target.** A predictable, transparent project that external contributors and enterprises can rely on.

**Requirements.**

- **MUST** define a release process, a deprecation policy, and an LTS/support window, with versioned upgrade guides.
- **MUST** formalize the RFC process already in use (proposal → discussion → acceptance → implementation).
- **MUST** publish a governance model (maintainer roles, decision-making), `security.txt` (RFC 9116), and a security-patch process for supported versions.
- **SHOULD** adopt a contributor agreement (DCO or CLA), select a license, and document a trademark policy; **MAY** set up sponsorship.

**Priority** P2 · **Milestone** C.

## 9. Compatibility & DI maturity

**Have.** A minimal container (factories, shared flag) and a custom autoloader; ad-hoc runtime requirements; code currently only exercised on the author's OS.

**Missing.** First-class support for all three desktop/server platforms, a published compatibility matrix, container autowiring, tagged/contextual bindings, and a kernel event catalog.

**Target.** Runs out of the box and behaves identically on **Linux, macOS, and Windows**; a container that removes boilerplate; a clearly stated support surface.

**Requirements.**

- **MUST** support Linux, macOS, and Windows out of the box with no OS-specific setup; all platform divergences (paths, filesystem case, line endings, permissions, temp dirs, console, signals, extensions, file locking) are handled centrally per [AGENTS §2.8][R7].
- **MUST** run CI on `ubuntu-latest`, `macos-latest`, and `windows-latest`; a feature is done only when green on all three ([testing][R2]).
- **MUST** publish a compatibility matrix: OS × PHP versions, required extensions (`ext-pdo`, `ext-sodium`, `ext-mbstring`) with per-OS install notes, and deployment targets (Nginx/Apache/containers).
- **MUST** provide a container-based dev environment (Docker) so contributors get identical behavior regardless of host OS.
- **MUST** add container autowiring, tagged services, and contextual binding; implement PSR-11.
- **SHOULD** publish a kernel lifecycle event catalog (request received, response sent, exception, terminating) on PSR-14.

**Priority** P1 · **Milestone** E.

## 10. Loose ends

Items already identified elsewhere that must not be dropped.

- **Audit findings F-01 … F-15** are documented but not yet fixed in code. F-01 (directory case), F-02 (secrets), F-03 (DEBUG logging), F-06 (SQL identifiers), F-08 (static/PHP execution) are **P0** and gate everything downstream.
- **PSR adoption** is not yet a tracked task. Order: PSR-11 + PSR-3 → PSR-7/17 + PSR-15 → PSR-14 + PSR-20 → PSR-6/16 → PSR-18.
- **Open decisions to close:** execution model ([§1](#1-runtime--performance)); multi-tenancy ([§7](#7-data-governance--compliance)); ASVS target level, token key storage (KMS vs env), and MFA priority (from [R1]/[R3]).

**Priority** P0 · **Milestone** E.

## Milestones

| Milestone | Definition | Gated by |
|---|---|---|
| **Enterprise-ready (E)** | Safe to run in production for a serious workload. | F-01…F-15 fixed; runtime/cache; persistence + migrations; CLI; validation + adapters; observability; DI maturity; security phases S0–S3 [R1]; auth A1–A4 [R3]; testing gates [R2]. |
| **Community-ready (C / 1.0)** | Attractive and safe for external adopters and contributors. | Background jobs; i18n/mail/fs; data governance; release & governance process; docs site; plugin ecosystem materials [R4]; security phases S4–S5 [R1]; auth A5 [R3]. |
| **Post-1.0 (1.x)** | Depth and optional capabilities. | Multi-tenancy; advanced query features; HATEOAS/OpenAPI generation; profiler polish. |

## References

- [R1]: ./security-and-api-spec.md "Security Hardening & Secure REST API specification"
- [R2]: ./testing.md "Testing Strategy & Procedure"
- [R3]: ./auth-toolkit-spec.md "Authentication & Authorization Toolkit specification"
- [R4]: ./plugin-architecture.md "Plugin System Architecture RFC"
- [R5]: ../AGENTS.md "Engineering & Documentation Standard"
- [R7]: ../AGENTS.md#28-cross-platform-portability "AGENTS §2.8 — Cross-platform portability"
