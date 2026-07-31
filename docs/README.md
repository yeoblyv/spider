---
id: docs.index
title: Spider Documentation
slug: /
category: Home
since: 1.0.0
status: draft
---

# Spider Documentation

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![php](https://img.shields.io/badge/php-%3E%3D8.2-777bb4)
![license](https://img.shields.io/badge/license-TBD-lightgrey)

Spider is a small, PSR-oriented PHP framework: a PSR-4 kernel, a middleware pipeline, a dependency container, and a security-first toolkit. This is the documentation home and navigation index. Every page follows one [standard template](./_TEMPLATE.md) and a shared [citation system](../AGENTS.md#34-navigation--citation-system).

## Quickstart

```bash
git clone https://github.com/<org>/spider-app.git
cd spider-app
composer install
php -S localhost:8000 -t public
```

## On this page

- [Contents](#contents)
- [Conventions](#conventions)
- [Reference index](#reference-index)

---

## Contents

The sidebar below mirrors the `docs/` directory. Pages marked *planned* are part of the target information architecture ([AGENTS §3.2](../AGENTS.md#32-information-architecture)) and not yet written.

### Getting Started

- Introduction — *planned*
- [Quickstart](#quickstart) — on this page
- Installation — *planned*

### Architecture

- Kernel & request pipeline — *planned*
- Container (dependency injection) — *planned*
- Middleware — *planned*
- Routing — *planned*
- MVC — *planned*

### Plugins

- [Plugin System Architecture (RFC)](./plugin-architecture.md) — Composer/Packagist, Laravel & Symfony models, PSR, drop-in

### Planning

- [Execution Plan — From Here to 1.0](./execution-plan.md) — the ordered, step-by-step path: where to start, where to finish
- [Development Plan & Capability Register](./roadmap.md) — what exists, what is missing, what it should become, by area

### Specification

- [Security Hardening & Secure REST API](./security-and-api-spec.md) — threat model, ASVS, defense-in-depth, API pipeline
- [Testing Strategy & Procedure](./testing.md) — test pyramid, security suite, coverage & mutation gates
- [Authentication & Authorization Toolkit](./auth-toolkit-spec.md) — opaque tokens, argon2id, libsodium, policy layer

### Contributing

- [Engineering & Documentation Standard](../AGENTS.md) — code and docs rules for every contributor
- [Documentation page template](./_TEMPLATE.md) — start every new page here

### Reports

- `Spider_Framework_Audit.pdf` — initial codebase audit
- `Spider_Roadmap_v2.pdf` — development strategy and roadmap

## Conventions

- **Language.** Every page and code comment is written in English ([AGENTS §Golden Rules](../AGENTS.md#1-golden-rules)).
- **One topic per page.** Pages are isolated logical modules.
- **Stable identity.** Each page declares a permanent `id` in its front matter; files may move, `id` does not. The mapping lives in the [reference index](./reference-index.md).
- **Citations.** Prose that relies on another page cites it with a bracketed marker (`[R1]`) resolved in a per-page **References** section.

## Reference index

The [reference index](./reference-index.md) maps every stable page `id` to its current path — the single place to update when a file moves, so inbound links never break.

## References

- [R1]: ../AGENTS.md#3-documentation-standard "Documentation standard"
- [R2]: ./reference-index.md "Documentation ID → path registry"
- [R3]: ./_TEMPLATE.md "Canonical documentation page template"
