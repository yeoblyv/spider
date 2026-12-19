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

Stores route definitions and ordered middleware service identifiers.
Pass the application's container to restore middleware references. Callback
routes and directly attached middleware instances cannot be cached.

## Methods

### `__construct(Psr\SimpleCache\CacheInterface $cache, ?Psr\Container\ContainerInterface $container): mixed` {#routecache-__construct}

Use the application container to restore cached middleware references.

| Parameter | Type | Description |
|---|---|---|
| `$cache` | `Psr\SimpleCache\CacheInterface` |  |
| `$container` | `?Psr\Container\ContainerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(): bool` {#routecache-has}

Check whether a snapshot exists in the current format.

**Returns** `bool`
**Since** 1.0.0

### `store(Spider\Routing\RouteCollection $routes): void` {#routecache-store}

Compile all route definitions before writing the snapshot.

| Parameter | Type | Description |
|---|---|---|
| `$routes` | `Spider\Routing\RouteCollection` |  |

**Returns** `void`
**Throws** `\RuntimeException` — When a route cannot be cached or the write fails.
**Since** 1.0.0

### `load(): Spider\Routing\RouteCollection` {#routecache-load}

Restore the snapshot, including the middleware order of the live routes.

**Returns** `Spider\Routing\RouteCollection`
**Throws** `\RuntimeException` — When the cache is invalid or a middleware container is missing.
**Since** 1.0.0

### `clear(): void` {#routecache-clear}

Delete the current and pre-versioned cache entries.

**Returns** `void`
**Since** 1.0.0

