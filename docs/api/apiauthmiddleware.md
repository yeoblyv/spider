---
id: api.apiauthmiddleware
title: ApiAuthMiddleware
slug: /api/apiauthmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ApiAuthMiddleware**

# ApiAuthMiddleware

*Class* · `Spider\Http\Middleware\Api\ApiAuthMiddleware`

Requires an authenticated Identity from a token guard (bearer or
api-key — anything implementing GuardInterface), attaching it to the
request as an attribute for downstream handlers and Policy checks.
Returns 401 with WWW-Authenticate on failure; the message is identical
whether a token was missing, malformed, expired, or revoked
(docs/security-and-api-spec.md §I.3's "MUST NOT reveal whether a token exists").
With a {@see TokenGuardInterface}, the token's claims are attached too, as
{@see self::CLAIMS_ATTRIBUTE}, for {@see RequireScopeMiddleware}.
A response to an authenticated request carries `Cache-Control: no-store`
unless the handler set its own Cache-Control, so neither a shared cache
nor the client keeps data meant for one caller. Error responses already
carry it through {@see \Spider\Http\ProblemDetails}.

## Methods

### `__construct(Spider\Security\Auth\GuardInterface $guard, string $scheme): mixed` {#apiauthmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$guard` | `Spider\Security\Auth\GuardInterface` |  |
| `$scheme` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#apiauthmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

