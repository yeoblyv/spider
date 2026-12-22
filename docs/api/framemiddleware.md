---
id: api.framemiddleware
title: FrameMiddleware
slug: /api/framemiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **FrameMiddleware**

# FrameMiddleware

*Class* · `Spider\Http\Middleware\FrameMiddleware`

Wraps HTML responses in the shared header/footer layout.
Static files (marked by {@see \Spider\Http\StaticFileServer}) and
non-HTML content are left untouched.

## Methods

### `__construct(Spider\Path\PathProvider $paths, bool $enabled, array $onlyMethods, array $except): mixed` {#framemiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$paths` | `Spider\Path\PathProvider` |  |
| `$enabled` | `bool` |  |
| `$onlyMethods` | `array` |  |
| `$except` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#framemiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

