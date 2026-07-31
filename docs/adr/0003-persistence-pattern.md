# ADR-0003: Data Mapper / Repository over Active Record

**Status:** Accepted
**Date:** 2026-07-31

## Context

`docs/execution-plan.md` (Stage 3) and `docs/roadmap.md` §2 flag the
data-mapper-vs-active-record choice as a decision that shapes the schema and
the auth tables and should be resolved and documented before the persistence
layer grows further. No default is proposed in either document.

Active Record couples a domain object to its own persistence: `$user->save()`
requires the `User` instance to reach a database connection from somewhere
it wasn't explicitly given one, which in practice means a static accessor,
a service locator, or a base class holding shared connection state.

That conflicts directly with a decision already made and acted on in Stage 2:
the static `Spider\Database\DB` facade was removed specifically to close
audit finding F-07 (no global mutable state), in favor of connections and
services reached only through explicit constructor injection. Reintroducing
an Active Record base class would reopen the same problem one layer up.

## Decision

Spider uses the **Data Mapper / Repository** pattern: a plain data object
(entity/DTO, no persistence knowledge) and a separate mapper/repository
class that takes its database dependency through the constructor and knows
how to load, save, and query that entity. `Query`/`DB::table()` remain the
lower-level, array-returning query builder; repositories are built on top of
it, not a replacement for it.

## Consequences

- **Easier.** Every repository declares its database dependency explicitly
  and is trivially testable against the SQLite fixture already used for
  `Query` (`Tests\Fixtures\Database\SqliteDatabase`) — a fake connection
  passed to the constructor, no static state to reset between tests.
  Entities stay framework-agnostic: a plain object with no base class and no
  hidden behavior, consistent with "No global mutable state... depend on
  explicit composition/injection" (the engineering standard's own framing).
- **Harder.** More ceremony than Active Record for the simplest CRUD case —
  a repository class alongside each entity, rather than one class doing
  both. There is no framework-provided `find()`/`save()` on the entity
  itself; callers go through the repository.
- **Forecloses, for now.** An Active Record convenience layer built on top
  of repositories remains possible later as an opt-in addition, but is not
  designed for or shipped until a concrete need justifies reopening this
  decision as a new ADR.
