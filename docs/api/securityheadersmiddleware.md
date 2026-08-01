---
id: api.securityheadersmiddleware
title: SecurityHeadersMiddleware
slug: /api/securityheadersmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SecurityHeadersMiddleware**

# SecurityHeadersMiddleware

*Class* · `Spider\Http\Middleware\SecurityHeadersMiddleware`

Adds baseline security response headers and, optionally, a Content-Security
-Policy carrying a per-request script nonce.

## Methods

### `__construct(Spider\Security\Csp\Nonce $nonce, bool $enableCsp, string $csp): mixed` {#securityheadersmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$nonce` | `Spider\Security\Csp\Nonce` |  |
| `$enableCsp` | `bool` |  |
| `$csp` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#securityheadersmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

