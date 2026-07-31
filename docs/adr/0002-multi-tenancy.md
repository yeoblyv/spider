# ADR-0002: Multi-tenancy is out of scope until a tenant requirement exists

**Status:** Accepted
**Date:** 2026-07-31

## Context

`docs/execution-plan.md` (Stage 3) requires the multi-tenancy question to be
resolved before persistence and auth are built out further, because it
dictates row-level isolation and key scoping in the schema. Both
`docs/security-and-api-spec.md` (Open Decisions) and `docs/roadmap.md`
(Milestones) already converge on the same answer: multi-tenancy is explicitly
placed in the **post-1.0** milestone, with "out of scope until a tenant
requirement exists" proposed as the default.

No concrete tenant requirement exists today — Spider is a framework, not a
specific SaaS product with a known tenancy model.

## Decision

Multi-tenancy is **out of scope** for the schema, the query builder, and the
auth toolkit through 1.0. No tenant column, no schema-per-tenant or
database-per-tenant mechanism, and no row-level isolation helper are built
speculatively. A single Spider application serves a single logical dataset.

## Consequences

- **Easier.** Migrations, the query builder, and the auth/session schema stay
  simple — no tenant-scoping join or filter has to be threaded through every
  query, and no isolation-bypass class of bug has to be defended against yet.
- **Forecloses, for now.** An application that needs multi-tenancy today
  must implement it itself (e.g., a `tenant_id` column and manual scoping,
  or separate database connections per tenant using the multiple
  named-connection support this stage adds). Retrofitting a native mechanism
  later is possible but not free: it will touch migrations, the query
  builder, and auth simultaneously, which is exactly why this decision is
  recorded now rather than left implicit.
- **Reopens when:** a concrete tenant isolation requirement exists — at that
  point this ADR is superseded by a new one that also resolves the isolation
  model (shared schema with row-level scoping vs. schema/database-per-tenant).
