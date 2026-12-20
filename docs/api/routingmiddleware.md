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
A matched route's own middleware (see {@see \Spider\Routing\Route::withMiddleware()})
runs around the dispatch through a nested {@see MiddlewareQueue}. This
middleware is terminal for the routing concern: on a match it returns the
dispatched response directly rather than delegating to $handler.
A HEAD request runs the HEAD route, or the GET route when there is none,
and gets that route's status and headers with an empty body. An OPTIONS
request on a routed path without an OPTIONS route gets 204 and an Allow
header listing the path's methods.

## Methods

### `__construct(Spider\Routing\RouterInterface $router, Spider\Routing\DispatcherInterface $dispatcher): mixed` {#routingmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$router` | `Spider\Routing\RouterInterface` |  |
| `$dispatcher` | `Spider\Routing\DispatcherInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#routingmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Throws** `NotFoundHttpException` — When no route matches the path.
**Throws** `MethodNotAllowedHttpException` — When routes match the path but none allows the method.
**Since** 1.0.0

