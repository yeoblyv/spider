---
id: api.requirescopemiddleware
title: RequireScopeMiddleware
slug: /api/requirescopemiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RequireScopeMiddleware**

# RequireScopeMiddleware

*Class* · `Spider\Http\Middleware\Api\RequireScopeMiddleware`

Requires every listed scope on the token that authenticated the request.
Runs after {@see ApiAuthMiddleware}, which attaches the token's claims.
Without claims the request is unauthenticated (401). A missing scope is
403 with `WWW-Authenticate: Bearer error="insufficient_scope", scope="..."`
(RFC 6750 section 3.1).

## Methods

### `__construct(array $scopes, string $scheme): mixed` {#requirescopemiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$scopes` | `array` | Scopes the token must all carry. |
| `$scheme` | `string` | Authentication scheme named in the WWW-Authenticate header. |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#requirescopemiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

