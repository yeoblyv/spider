---
id: api.middlewarequeue
title: MiddlewareQueue
slug: /api/middlewarequeue
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MiddlewareQueue**

# MiddlewareQueue

*Class* · `Spider\Http\Middleware\MiddlewareQueue`

PSR-15 request handler that runs a fixed queue of middleware in order,
falling through to $fallback once the queue is exhausted.
Each handle() call advances by cloning itself with the next index rather
than mutating shared state, so the same queue instance can safely handle
more than one request (relevant for a route's own middleware, which is
built once and may be reused across requests within a worker runtime).

## Methods

### `__construct(array $queue, Psr\Http\Server\RequestHandlerInterface $fallback, int $index): mixed` {#middlewarequeue-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$queue` | `array` |  |
| `$fallback` | `Psr\Http\Server\RequestHandlerInterface` |  |
| `$index` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `handle(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#middlewarequeue-handle}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

