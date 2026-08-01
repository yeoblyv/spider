---
id: api.arraycache
title: ArrayCache
slug: /api/arraycache
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ArrayCache**

# ArrayCache

*Class* · `Spider\Cache\ArrayCache`

In-memory cache: data lives only for the current process. Useful for
tests and for anything scoped to a single request — not a substitute for
FileCache when data must survive between requests, since PHP-FPM's
shared-nothing model (ADR-0001) gives every request a fresh process.

## Methods

### `__construct(Psr\Clock\ClockInterface $clock): mixed` {#arraycache-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$clock` | `Psr\Clock\ClockInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `clear(): bool` {#arraycache-clear}

**Returns** `bool`
**Since** 1.0.0

