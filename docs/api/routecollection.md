---
id: api.routecollection
title: RouteCollection
slug: /api/routecollection
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RouteCollection**

# RouteCollection

*Class* · `Spider\Routing\RouteCollection`

Ordered collection of routes, with support for grouping a set of routes
under a shared path prefix and/or shared middleware — the mechanism behind
API versioning (e.g. a "/api/v1" group) and applying auth only to the
routes that need it (security-and-api-spec.md §I.9).

## Methods

### `add(Spider\Routing\Route $route): void` {#routecollection-add}

| Parameter | Type | Description |
|---|---|---|
| `$route` | `Spider\Routing\Route` |  |

**Returns** `void`
**Since** 1.0.0

### `group(string $prefix, callable $callback, array $middleware): void` {#routecollection-group}

Register routes under a shared prefix and/or middleware. Routes are added to this collection as $callback runs; nesting group() calls composes prefixes and middleware from the outside in.

| Parameter | Type | Description |
|---|---|---|
| `$prefix` | `string` |  |
| `$callback` | `callable` |  |
| `$middleware` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `all(): array` {#routecollection-all}

**Returns** `Route[]`
**Since** 1.0.0

