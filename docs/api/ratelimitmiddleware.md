---
id: api.ratelimitmiddleware
title: RateLimitMiddleware
slug: /api/ratelimitmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RateLimitMiddleware**

# RateLimitMiddleware

*Class* · `Spider\Http\Middleware\Api\RateLimitMiddleware`

Per-identity (when {@see ApiAuthMiddleware} ran first and attached one) or
per-IP rate limiting, returning 429 + Retry-After over the limit
(docs/security-and-api-spec.md §I.8). Every response — allowed or not —
carries X-RateLimit-Limit/Remaining.
$except exists for endpoints that must keep answering even when the API is
saturated — chiefly the liveness probe: an orchestrator that can't reach
it kills an otherwise-healthy process, and rate-limiting is exactly the
kind of transient condition liveness is supposed to be indifferent to.

## Methods

### `__construct(Spider\Http\RateLimit\RateLimiterInterface $limiter, int $limit, int $windowSeconds, array $except): mixed` {#ratelimitmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$limiter` | `Spider\Http\RateLimit\RateLimiterInterface` |  |
| `$limit` | `int` |  |
| `$windowSeconds` | `int` |  |
| `$except` | `array` | Path patterns exempt from rate limiting, e.g. "/api/v1/health". |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#ratelimitmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

