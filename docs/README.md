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
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)
![license](https://img.shields.io/badge/license-TBD-lightgrey)

Spider is a small, PSR-oriented PHP framework: a PSR-4 kernel, a middleware pipeline, a dependency container, and a security-first toolkit. This is the documentation home and navigation index. Every page follows one [standard template](./_TEMPLATE.md) and a shared citation system.

## Quickstart

```bash
git clone https://github.com/yeoblyv/spider.git
cd spider
composer install
php -S localhost:8000 -t Public
```

See [Installation](./getting-started/installation.md) for prerequisites and configuration.

## On this page

- [Contents](#contents)
- [Conventions](#conventions)
- [Reference index](#reference-index)

---

## Contents

The sidebar below mirrors the `docs/` directory. Pages marked *planned* are part of the target information architecture and not yet written.

### Getting Started

- Introduction — *planned*
- [Quickstart](./getting-started/quickstart.md) — the shortest path to a running instance
- [Installation](./getting-started/installation.md) — prerequisites, directory layout, configuration

### Architecture

- [Kernel](./architecture/kernel.md) — the two request pipelines and how they're assembled
- [Container](./architecture/container.md) — autowiring, lifecycle, contextual bindings
- Middleware — *planned*
- [Routing](./architecture/routing.md) — route declaration, groups, caching
- [Views](./architecture/views.md) — templates, escaping by default, raw output
- [Stability](./architecture/stability.md) — stable and experimental APIs, how experimental integrations are switched on

### Extending

- [Plugin Authoring Tutorial](./extending/plugin-tutorial.md) - the plugin contract, Composer discovery and PSR-14 events, worked example

### API Reference

- [API Reference](./api/README.md) — generated per-symbol reference for every public class/interface/enum/trait under `Spider/`

### Plugins

- [Plugin System Architecture (RFC)](./plugin-architecture.md) - what 1.0 ships and the design planned for 1.x

### Planning

- [Execution Plan — From Here to 1.0](./execution-plan.md) — the ordered, step-by-step path: where to start, where to finish
- [Development Plan & Capability Register](./roadmap.md) — what exists, what is missing, what it should become, by area

### Specification

- [Security Hardening & Secure REST API](./security-and-api-spec.md) — threat model, ASVS, defense-in-depth, API pipeline
- [Testing Strategy & Procedure](./testing.md) — test pyramid, security suite, coverage & mutation gates
- [Authentication & Authorization Toolkit](./auth-toolkit-spec.md) — opaque tokens, argon2id, libsodium, policy layer

### Contributing

- [Documentation page template](./_TEMPLATE.md) — start every new page here
- [RFC Process](./contributing/rfc-process.md) — how a substantial change is proposed and decided
- [Contribution guide](https://github.com/yeoblyv/spider/blob/main/CONTRIBUTING.md) for pull request checks and release tag rules

## Conventions

- **Language.** Every page and code comment is written in English.
- **One topic per page.** Pages are isolated logical modules.
- **Stable identity.** Each page declares a permanent `id` in its front matter; files may move, `id` does not. The mapping lives in the [reference index](./reference-index.md).
- **Citations.** Prose that relies on another page cites it with a bracketed marker (`[R1]`) resolved in a per-page **References** section.

## Reference index

The [reference index](./reference-index.md) maps every stable page `id` to its current path — the single place to update when a file moves, so inbound links never break.

## References

- [R2]: ./reference-index.md "Documentation ID → path registry"
- [R3]: ./_TEMPLATE.md "Canonical documentation page template"
