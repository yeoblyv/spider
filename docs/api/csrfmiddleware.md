---
id: api.csrfmiddleware
title: CsrfMiddleware
slug: /api/csrfmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CsrfMiddleware**

# CsrfMiddleware

*Class* · `Spider\Http\Middleware\CsrfMiddleware`

Validates a CSRF token on state-changing requests.
The token is read from the `_csrf` parsed-body field or the
`X-CSRF-Token` header. Paths matching an `$except` prefix mask (e.g.
'/api/public*') are skipped.
The middleware never creates a token: a form creates it when it renders
one (see {@see CsrfTokenManager::token()}). A request that renders no form
and sends no token, such as a static file, a 404 or an API call, starts no
session.

## Methods

### `__construct(Spider\Security\Csrf\CsrfTokenManager $tokens, array $except): mixed` {#csrfmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$tokens` | `Spider\Security\Csrf\CsrfTokenManager` |  |
| `$except` | `array` | Prefix masks to exempt, e.g. '/api/public*'. |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#csrfmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

