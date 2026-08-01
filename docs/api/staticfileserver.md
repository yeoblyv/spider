---
id: api.staticfileserver
title: StaticFileServer
slug: /api/staticfileserver
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **StaticFileServer**

# StaticFileServer

*Class* · `Spider\Http\StaticFileServer`

Resolves and serves files from a base directory with conditional-request
(ETag / Last-Modified) support.
Serves bytes only, never executes code: PHP handlers are reached exclusively
through explicit routes (see {@see \Spider\Routing\HandlerType::SERVER}), so
a file dropped into a served directory can never run as a script.

## Methods

### `__construct(?Psr\Clock\ClockInterface $clock): mixed` {#staticfileserver-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$clock` | `?Psr\Clock\ClockInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `serve(string $baseDir, Psr\Http\Message\ServerRequestInterface $request): ?Psr\Http\Message\ResponseInterface` {#staticfileserver-serve}

| Parameter | Type | Description |
|---|---|---|
| `$baseDir` | `string` |  |
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `?Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

