---
id: api.corsmiddleware
title: CorsMiddleware
slug: /api/corsmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CorsMiddleware**

# CorsMiddleware

*Class* · `Spider\Http\Middleware\Api\CorsMiddleware`

Strict CORS: an explicit origin allow-list, never a wildcard combined with
credentials, and correct preflight handling (docs/security-and-api-spec.md
§I.7). A cross-origin request whose Origin is not on the allow-list gets
no CORS headers at all — fail closed, the browser blocks it.

## Methods

### `__construct(array $allowedOrigins, array $allowedMethods, array $allowedHeaders, bool $allowCredentials, int $maxAgeSeconds): mixed` {#corsmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$allowedOrigins` | `array` | Exact origins (e.g. "https://app.example.com"), or ["*"] for a public, non-credentialed API. Must not be ["*"] together with $allowCredentials. |
| `$allowedMethods` | `array` |  |
| `$allowedHeaders` | `array` |  |
| `$allowCredentials` | `bool` |  |
| `$maxAgeSeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#corsmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

