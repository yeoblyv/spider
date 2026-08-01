---
id: api.router
title: Router
slug: /api/router
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Router**

# Router

*Class* · `Spider\Routing\Router`

Matches an incoming HTTP method and URI against the route collection.

## Methods

### `__construct(Spider\Routing\RouteCollection $routes): mixed` {#router-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$routes` | `Spider\Routing\RouteCollection` |  |

**Returns** `mixed`
**Since** 1.0.0

### `match(string $method, string $path): ?Spider\Routing\Route` {#router-match}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$path` | `string` |  |

**Returns** `?Spider\Routing\Route`
**Since** 1.0.0

### `getAllowedMethods(string $path): array` {#router-getallowedmethods}

Methods allowed for a path whose pattern matches but whose method did not (used to build a 405 Allow header).

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string[]` — e.g. ['GET','POST']
**Since** 1.0.0

