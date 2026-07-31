# ADR-0001: Execution model

**Status:** Accepted
**Date:** 2026-07-31

## Context

`docs/execution-plan.md` (Stage 2) requires the execution model to be decided
before the container, persistence, and auth work lands, because it
constrains global-state rules and object lifecycles: a long-running worker
runtime (RoadRunner, FrankenPHP, Swoole) keeps application memory — including
container instances — alive across requests, so any accidental shared or
static state leaks between unrelated requests. A classic shared-nothing model
does not have this failure mode by construction.

Swoole was ruled out outright: it does not target Windows, and
`docs/roadmap.md` §9 and the engineering standard both require the framework
to run identically on Linux, macOS, and Windows with no OS-specific setup.

## Decision

Spider targets **PHP-FPM (or an equivalent shared-nothing SAPI: `php -S`,
Apache mod_php)** as its baseline execution model. Every request gets a
fresh `Container` and fresh service instances; nothing in the framework core
relies on state surviving between requests.

The container and kernel are still written to avoid the specific patterns
that would make a future worker-runtime adapter (RoadRunner or FrankenPHP,
both of which support Windows) harder to add later: no static/global mutable
state anywhere in the framework core, and request-scoped data is passed
explicitly rather than cached on long-lived singletons.

## Consequences

- **Easier.** No per-request reset/cleanup logic is needed anywhere in the
  core; a request that throws or leaks memory cannot corrupt the next one;
  the framework runs unmodified on any host that runs PHP-FPM, including
  ordinary shared hosting, with zero additional runtime dependency.
- **Harder.** Spider does not benefit from a warm opcode/class-loaded state
  between requests; per-request bootstrap cost (container wiring, route
  compilation) is paid on every request until the caching work in
  `docs/roadmap.md` §1 lands.
- **Forecloses, for now.** Adopting a worker runtime remains possible later
  as an opt-in adapter, but is not designed for or tested against until a
  concrete need justifies reopening this decision as a new ADR.
