# Governance & Operating Model

**Owner:** Yehor Oblyvantsov
**Status:** normative — reviewed at least every 6 months.
**Applies to:** The Spider open-source framework and its official plugins.

## 1. Purpose

This document defines how the Spider project makes decisions, who holds authority over what, and how contributors can engage with the project governance.

## 2. Current structure

Spider is a single-owner open-source project. Currently, all maintainer roles are held by the owner. There is no board or external decision-makers today. The goal is to build a predictable, transparent project that external contributors and enterprises can rely on.

## 3. Decision rights

| Decision | Who decides | Notes |
|---|---|---|
| Product direction / roadmap | Owner | Follows the published Execution Plan and Roadmap. |
| Architecture decisions | Maintainers / Owner | Recorded as an ADR via the RFC process. |
| Day-to-day code changes | Maintainers | Merged once CI passes and review is approved. |
| Version bump (type and number) | Owner | |
| License selection or change | Owner | |
| Cutting and publishing a release | Owner | |
| Security incident triage | Maintainers | See [INCIDENT_RESPONSE.md](INCIDENT_RESPONSE.md). |
| Public disclosure of an incident | Owner | Never automated. |

## 4. RFC Process

Major changes—architectural shifts, new core features, or deprecations—must go through a formal Request for Comments (RFC).
See [RFC Process](docs/contributing/rfc-process.md) for details on how to propose and discuss changes.

## 5. Decision records (ADR)

Any decision that changes architecture, process, or policy is recorded as an Architecture/Decision Record under `docs/adr/`.
These records are immutable once accepted.

## Changelog

- `1.0.0` — Initial version.
