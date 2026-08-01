---
id: api.staticfileserverinterface
title: StaticFileServerInterface
slug: /api/staticfileserverinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **StaticFileServerInterface**

# StaticFileServerInterface

*Interface* · `Spider\Http\StaticFileServerInterface`

## Methods

### `serve(string $baseDir, Psr\Http\Message\ServerRequestInterface $request): ?Psr\Http\Message\ResponseInterface` {#staticfileserverinterface-serve}

Attempt to serve the file $request's path resolves to inside $baseDir; null if nothing matches.

| Parameter | Type | Description |
|---|---|---|
| `$baseDir` | `string` |  |
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `?Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

