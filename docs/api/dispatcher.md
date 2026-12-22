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
Controller targets use the "FQCN@method" form. The application supplies the
views directory; a controller factory may be injected to build controllers
through a container.

## Methods

### `__construct(string $viewsPath, ?callable $controllerFactory, ?Spider\Security\Csp\Nonce $nonce, ?Spider\Security\Csrf\CsrfTokenManager $csrf): mixed` {#dispatcher-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$viewsPath` | `string` | Base directory for view templates, supplied by the application. |
| `$controllerFactory` | `?callable` | function(string $fqcn): object |
| `$nonce` | `?Spider\Security\Csp\Nonce` | CSP nonce shared with the views; a fresh one when omitted. |
| `$csrf` | `?Spider\Security\Csrf\CsrfTokenManager` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $viewsPath is empty.
**Since** 1.0.0

### `dispatch(Spider\Routing\RouteMatch $match, Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#dispatcher-dispatch}

Runs the route's handler and returns its response.

| Parameter | Type | Description |
|---|---|---|
| `$match` | `Spider\Routing\RouteMatch` |  |
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Throws** `\RuntimeException` — When a controller target is malformed, its class or method does not exist, or the action does not return a response.
**Since** 1.0.0

