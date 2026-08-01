---
id: api.dispatcher
title: Dispatcher
slug: /api/dispatcher
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Dispatcher**

# Dispatcher

*Class* · `Spider\Routing\Dispatcher`

Invokes the handler bound to a matched route.
Controller targets use the "FQCN@method" form. A container is optional: a
controller factory and views path may be injected instead.

## Methods

### `__construct(mixed $controllerFactory, ?string $viewsPath, ?Spider\Security\Csp\Nonce $nonce): mixed` {#dispatcher-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$controllerFactory` | `callable|null` | function(string $fqcn): object |
| `$viewsPath` | `?string` | Base directory for view templates. |
| `$nonce` | `?Spider\Security\Csp\Nonce` |  |

**Returns** `mixed`
**Since** 1.0.0

### `dispatch(Spider\Routing\Route $route, Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#dispatcher-dispatch}

| Parameter | Type | Description |
|---|---|---|
| `$route` | `Spider\Routing\Route` |  |
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

