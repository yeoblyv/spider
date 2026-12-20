---
id: api.staticmiddleware
title: StaticMiddleware
slug: /api/staticmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **StaticMiddleware**

# StaticMiddleware

*Class* · `Spider\Http\Middleware\StaticMiddleware`

Serves files from the public directory for GET and HEAD requests and passes
everything else on. A HEAD response carries the GET headers, Content-Length
included, with an empty body.

## Methods

### `__construct(Spider\Http\StaticFileServer $static, Spider\Path\PathProvider $paths): mixed` {#staticmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$static` | `Spider\Http\StaticFileServer` |  |
| `$paths` | `Spider\Path\PathProvider` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#staticmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

