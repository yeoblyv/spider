---
id: api.routingmiddleware
title: RoutingMiddleware
slug: /api/routingmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RoutingMiddleware**

# RoutingMiddleware

*Class* · `Spider\Http\Middleware\RoutingMiddleware`

Matches the request against the route table and dispatches it.
A matched route's own middleware (see {@see \Spider\Routing\Route::middleware()})
runs around the dispatch through a nested {@see MiddlewareQueue}. This
middleware is terminal for the routing concern: on a match it returns the
dispatched response directly rather than delegating to $handler.

## Methods

### `__construct(Spider\Routing\Router $router, Spider\Routing\Dispatcher $dispatcher): mixed` {#routingmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$router` | `Spider\Routing\Router` |  |
| `$dispatcher` | `Spider\Routing\Dispatcher` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#routingmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

