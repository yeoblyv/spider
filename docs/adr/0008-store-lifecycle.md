---
id: adr.store-lifecycle
title: Store lifecycle
slug: /adr/0008-store-lifecycle
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **ADR-0008**

# Store lifecycle

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

## On this page

- [Context](#context)
- [Decision](#decision)
- [Consequences](#consequences)
- [Verification](#verification)

## Context

The token, login-throttle and rate-limit stores only ever added rows. Nothing revoked all of a subject's tokens after a compromise, listed a subject's sessions, erased a subject's tokens, or deleted expired and revoked tokens and stale throttle and rate-limit rows. Those rows hold personal data: subject ids, login ids and client addresses.

Each of these operations is a method on a store interface. Adding a method to an interface after 1.0 breaks every implementation, so the stable stores need them before 1.0.

## Decision

1.0 adds the lifecycle operations to the stable stores:

| Interface | Added |
|---|---|
| `TokenRepositoryInterface` | `revokeBySubject()`, `findBySubject()`, `deleteBySubject()`, `deleteExpired()` |
| `TokenServiceInterface` | `revokeAllFor()` (log out everywhere), `listFor()` (active tokens as claims), `purge()` |
| `ThrottleStoreInterface` | `prune()` |
| `RateLimiterInterface` | `prune()` |

Every implementation implements them. The Redis rate limiter's counters expire with their window, so its `prune()` returns 0. The Redis throttle store keeps no index of its keys and returns 0 too; its keys do not expire yet, a limitation of the experimental Redis adapters.

The experimental stores, queue dead letters, the consent log and the Redis client, get their lifecycle operations in 1.x as separate, optional capability interfaces that an implementation may also implement, checked with `instanceof`. Adding such an interface does not break existing implementations, so these stores do not need the operations before 1.0.

The framework does not schedule purging. An application calls `TokenServiceInterface::purge()` and the two `prune()` methods from a scheduled command, for example daily.

## Consequences

- A purged revoked refresh token is unknown rather than revoked. Presenting it again is still refused, but it is no longer detected as reuse, so its family is not revoked and no alert is raised. The purge cutoff must therefore lie at least one refresh-token lifetime in the past.
- A throttle or rate-limit row pruned while it still counts would reset that key's budget. A cutoff older than the throttle's decay period and the longest rate-limit window changes no decision.
- Erasing a subject's data includes `TokenRepositoryInterface::deleteBySubject()`, which an application registers with its erasure handlers.

## Verification

`TokenServiceTest`, `DatabaseTokenRepositoryTest`, `DatabaseThrottleStoreTest`, `DatabaseRateLimiterTest` and the Redis store tests cover each operation, including cutoffs given in a non-UTC timezone and subjects whose id is an integer.

## Changelog

- `1.0.0` — Initial version.
