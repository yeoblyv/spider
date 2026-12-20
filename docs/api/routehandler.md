---
id: api.routehandler
title: RouteHandler
slug: /api/routehandler
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RouteHandler**

# RouteHandler

*Class* · `Spider\Routing\RouteHandler`

Terminal PSR-15 handler that dispatches a single, already-matched route.

## Methods

### `__construct(Spider\Routing\DispatcherInterface $dispatcher, Spider\Routing\RouteMatch $match): mixed` {#routehandler-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$dispatcher` | `Spider\Routing\DispatcherInterface` |  |
| `$match` | `Spider\Routing\RouteMatch` |  |

**Returns** `mixed`
**Since** 1.0.0

### `handle(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#routehandler-handle}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

