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
| `std.engineering` | Engineering & Documentation Standard | `AGENTS.md` | Contributing | normative |
| `spec.plugin-architecture` | Plugin System Architecture RFC | `docs/plugin-architecture.md` | Specification | draft |
| `spec.security-and-api` | Security Hardening & Secure REST API | `docs/security-and-api-spec.md` | Specification | draft |
| `spec.testing` | Testing Strategy & Procedure | `docs/testing.md` | Specification | draft |
| `spec.auth-toolkit` | Authentication & Authorization Toolkit | `docs/auth-toolkit-spec.md` | Specification | draft |
| `plan.roadmap` | Development Plan & Capability Register | `docs/roadmap.md` | Planning | draft |
| `plan.execution` | Execution Plan — From Here to 1.0 | `docs/execution-plan.md` | Planning | draft |

## Rules

- **`id` is permanent.** Once assigned, an `id` is never reused or renamed. If a page's topic changes fundamentally, retire the `id` and create a new one.
- **One row per page.** Every Markdown page under `docs/` (and the root `AGENTS.md`) has exactly one row.
- **Update on move.** Moving or renaming a file changes only its `Path` cell here; all `[Rn]` citations elsewhere continue to resolve because they point at paths that this index keeps authoritative.
- **New page checklist.** Create from [`_TEMPLATE.md`](./_TEMPLATE.md) → assign a unique `id` in front matter → add a row here → link it from the [documentation home](./README.md) sidebar.
- **Status values.** `draft` · `stable` · `deprecated` · `normative` (for standards) · `n/a` (for the template).

## References

- [R1]: ./README.md "Documentation home & sidebar"
- [R2]: ../AGENTS.md#34-navigation--citation-system "Navigation & citation system"
- [R3]: ./_TEMPLATE.md "Canonical documentation page template"
