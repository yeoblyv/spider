---
id: docs.reference-index
title: Documentation Reference Index
slug: /reference-index
category: Home
since: 1.0.0
status: draft
---

[Docs](./README.md) / **Reference Index**

# Documentation Reference Index

![status](https://img.shields.io/badge/status-draft-9e9e9e)

This is the registry that maps every stable page `id` to its current path. It exists so that a page can be **moved or renamed in exactly one place** without breaking inbound links or citations. When you move a file, update its row here; never change the `id` itself.

## On this page

- [Registry](#registry)
- [Rules](#rules)
- [References](#references)

---

## Registry

Paths are relative to the repository root.

| ID | Title | Path | Category | Status |
|---|---|---|---|---|
| `docs.index` | Spider Documentation (home) | `docs/README.md` | Home | draft |
| `docs.reference-index` | Documentation Reference Index | `docs/reference-index.md` | Home | draft |
| `doc.template` | Canonical page template | `docs/_TEMPLATE.md` | Home | n/a |
| `adr.package-boundary` | Package boundary | `docs/adr/0004-package-boundary.md` | Architecture | draft |
| `adr.platform` | Supported runtime | `docs/adr/0005-platform.md` | Architecture | draft |
| `adr.extension-contract` | Extension contract | `docs/adr/0006-extension-contract.md` | Architecture | draft |
| `adr.application-defaults` | Application defaults | `docs/adr/0007-application-defaults.md` | Architecture | draft |
| `adr.store-lifecycle` | Store lifecycle | `docs/adr/0008-store-lifecycle.md` | Architecture | draft |
| `spec.plugin-architecture` | Plugin System Architecture RFC | `docs/plugin-architecture.md` | Specification | draft |
| `spec.security-and-api` | Security Hardening & Secure REST API | `docs/security-and-api-spec.md` | Specification | draft |
| `spec.testing` | Testing Strategy & Procedure | `docs/testing.md` | Specification | draft |
| `spec.auth-toolkit` | Authentication & Authorization Toolkit | `docs/auth-toolkit-spec.md` | Specification | draft |
| `plan.roadmap` | Development Plan & Capability Register | `docs/roadmap.md` | Planning | draft |
| `plan.execution` | Execution Plan — From Here to 1.0 | `docs/execution-plan.md` | Planning | draft |
| `contributing.index` | Contributing | `docs/contributing/README.md` | Contributing | draft |
| `contributing.rfc-process` | RFC Process | `docs/contributing/rfc-process.md` | Contributing | stable |
| `contributing.dco` | Developer Certificate of Origin | `docs/contributing/dco.md` | Contributing | deprecated |
| `getting-started.index` | Getting Started | `docs/getting-started/README.md` | Getting Started | draft |
| `getting-started.installation` | Installation | `docs/getting-started/installation.md` | Getting Started | draft |
| `getting-started.quickstart` | Quickstart | `docs/getting-started/quickstart.md` | Getting Started | draft |
| `architecture.index` | Architecture | `docs/architecture/README.md` | Architecture | draft |
| `architecture.kernel` | Kernel | `docs/architecture/kernel.md` | Architecture | draft |
| `architecture.container` | Container | `docs/architecture/container.md` | Architecture | draft |
| `architecture.routing` | Routing | `docs/architecture/routing.md` | Architecture | draft |
| `architecture.views` | Views | `docs/architecture/views.md` | Architecture | draft |
| `architecture.auth` | Security & Auth | `docs/architecture/auth.md` | Architecture | draft |
| `architecture.persistence` | Persistence | `docs/architecture/persistence.md` | Architecture | draft |
| `architecture.observability` | Observability | `docs/architecture/observability.md` | Architecture | draft |
| `architecture.stability` | Stability | `docs/architecture/stability.md` | Architecture | draft |
| `extending.index` | Extending | `docs/extending/README.md` | Extending | draft |
| `extending.plugin-tutorial` | Authoring a Plugin | `docs/extending/plugin-tutorial.md` | Extending | draft |
| `api.index` | API Reference | `docs/api/README.md` | API Reference | draft |

## Rules

- **`id` is permanent.** Once assigned, an `id` is never reused or renamed. If a page's topic changes fundamentally, retire the `id` and create a new one.
- **One row per page.** Every Markdown page under `docs/` has exactly one row — with one carve-out: the individual pages under `docs/api/` (everything but `docs/api/README.md`, already listed as `api.index`). Their `id`/`slug` is generated deterministically from the class name by `scripts/generate_api_docs.php` on every run, and `docs/api/README.md` is itself their authoritative, always-current index — a per-page row here would only duplicate that and drift the moment a class is added, renamed, or removed.
- **Update on move.** Moving or renaming a file changes only its `Path` cell here; all `[Rn]` citations elsewhere continue to resolve because they point at paths that this index keeps authoritative.
- **New page checklist.** Create from [`_TEMPLATE.md`](./_TEMPLATE.md) → assign a unique `id` in front matter → add a row here → link it from the [documentation home](./README.md) sidebar.
- **Status values.** `draft` · `stable` · `experimental` (generated API pages of experimental symbols) · `deprecated` · `normative` (for standards) · `n/a` (for the template).

## References

- [R1]: ./README.md "Documentation home & sidebar"
- [R3]: ./_TEMPLATE.md "Canonical documentation page template"
