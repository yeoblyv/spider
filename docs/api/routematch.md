---
id: api.routematch
title: RouteMatch
slug: /api/routematch
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RouteMatch**

# RouteMatch

*Class* · `Spider\Routing\RouteMatch`

A route and the parameters captured for one request.

## Methods

### `__construct(Spider\Routing\Route $route, array $params): mixed` {#routematch-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$route` | `Spider\Routing\Route` |  |
| `$params` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

### `getRoute(): Spider\Routing\Route` {#routematch-getroute}

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `getParams(): array` {#routematch-getparams}

**Returns** `array<string, string|null>`
**Since** 1.0.0

