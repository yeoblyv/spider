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

The first route that allows the upper-case method and matches the path. A HEAD request without a HEAD route falls back to the GET route.

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$path` | `string` |  |

**Returns** `?Spider\Routing\Route`
**Since** 1.0.0

### `getAllowedMethods(string $path): array` {#router-getallowedmethods}

Methods the path answers, sorted, for the Allow header of 405 and OPTIONS responses: those of every route whose pattern matches, plus OPTIONS, and HEAD when GET is allowed. Empty when no route matches.

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string[]` — e.g. ['GET','HEAD','OPTIONS','POST']
**Since** 1.0.0

