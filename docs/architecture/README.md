---
id: architecture.index
title: Architecture
slug: /architecture
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **Architecture**

# Architecture

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

How Spider's own core is put together: the request pipeline, the container, routing, security, persistence, and observability.

## Pages

- [Kernel](./kernel.md) — the two request pipelines and how they're assembled
- [Container](./container.md) — autowiring, lifecycle, contextual bindings
- [Routing](./routing.md) — route declaration, groups, caching
- [Views](./views.md) — templates, escaping by default, raw output
- [Security & Auth](./auth.md) — guards, tokens, key rotation, the authorization gate
- [Persistence](./persistence.md) — the query builder, transactions, migrations
- [Observability](./observability.md) — tracing, metrics, health checks, alerting
- [Stability](./stability.md) — stable and experimental APIs, how experimental integrations are switched on

## See also

- [Getting Started](../getting-started/README.md)
- [API Reference](../api/README.md)

## References

- [R1]: ./kernel.md#overview "Kernel — Overview"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
