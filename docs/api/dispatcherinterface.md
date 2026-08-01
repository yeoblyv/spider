---
id: api.dispatcherinterface
title: DispatcherInterface
slug: /api/dispatcherinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DispatcherInterface**

# DispatcherInterface

*Interface* · `Spider\Routing\DispatcherInterface`

## Methods

### `dispatch(Spider\Routing\Route $route, Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#dispatcherinterface-dispatch}

Invoke the handler for a matched route and return the response it produces.

| Parameter | Type | Description |
|---|---|---|
| `$route` | `Spider\Routing\Route` |  |
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

