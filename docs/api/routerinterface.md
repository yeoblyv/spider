---
id: api.routerinterface
title: RouterInterface
slug: /api/routerinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RouterInterface**

# RouterInterface

*Interface* · `Spider\Routing\RouterInterface`

## Methods

### `match(string $method, string $path): ?Spider\Routing\RouteMatch` {#routerinterface-match}

The matching route and request parameters, or null if none matches.

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$path` | `string` |  |

**Returns** `?Spider\Routing\RouteMatch`
**Since** 1.0.0

### `getAllowedMethods(string $path): array` {#routerinterface-getallowedmethods}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `list<string>` — Allowed method names for a routed path.
**Since** 1.0.0

