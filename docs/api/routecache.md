---
id: api.routecache
title: RouteCache
slug: /api/routecache
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RouteCache**

# RouteCache

*Class* · `Spider\Routing\RouteCache`

Caches the compiled route table so production doesn't rebuild it (and
recompile every path pattern) on every request (roadmap §1). Transparent
by convention, not automatic — an application checks {@see has()} at boot
and falls back to building routes normally when no cache is warm, managed
via the `route:cache`/`route:clear` console commands.
A CALLBACK route (a route registered with a closure, e.g. `Route::callback()`)
cannot be cached: a closure is code, not data, and has no general,
reliable serialization. store() rejects a RouteCollection containing one —
convert it to a controller action to make it cacheable.

## Methods

### `__construct(Psr\SimpleCache\CacheInterface $cache): mixed` {#routecache-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$cache` | `Psr\SimpleCache\CacheInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(): bool` {#routecache-has}

**Returns** `bool`
**Since** 1.0.0

### `store(Spider\Routing\RouteCollection $routes): void` {#routecache-store}

| Parameter | Type | Description |
|---|---|---|
| `$routes` | `Spider\Routing\RouteCollection` |  |

**Returns** `void`
**Throws** `\RuntimeException` — When $routes contains a CALLBACK route.
**Since** 1.0.0

### `load(): Spider\Routing\RouteCollection` {#routecache-load}

Per-route middleware is not preserved — see the class docblock.

**Returns** `Spider\Routing\RouteCollection`
**Since** 1.0.0

### `clear(): void` {#routecache-clear}

**Returns** `void`
**Since** 1.0.0

