---
id: api.authenforcemiddleware
title: AuthEnforceMiddleware
slug: /api/authenforcemiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AuthEnforceMiddleware**

# AuthEnforceMiddleware

*Class* · `Spider\Http\Middleware\AuthEnforceMiddleware`

Redirects unauthenticated requests to the login route, except for paths
matching one of the public patterns.

## Methods

### `__construct(Spider\Security\Auth\GuardInterface $auth, array $except, string $redirectTo): mixed` {#authenforcemiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$auth` | `Spider\Security\Auth\GuardInterface` |  |
| `$except` | `array` | Path patterns that remain public. |
| `$redirectTo` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#authenforcemiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

