---
id: api.unreachablerequesthandler
title: UnreachableRequestHandler
slug: /api/unreachablerequesthandler
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **UnreachableRequestHandler**

# UnreachableRequestHandler

*Class* · `Spider\Http\Middleware\UnreachableRequestHandler`

Terminal fallback for the top-level middleware queue.
RoutingMiddleware is always the last entry and never delegates further —
it either dispatches a matched route or throws, caught by ErrorMiddleware —
so this is only ever reached if the pipeline itself is misconfigured with
no routing step. Fails closed rather than returning an empty 200.

## Methods

### `handle(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#unreachablerequesthandler-handle}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

