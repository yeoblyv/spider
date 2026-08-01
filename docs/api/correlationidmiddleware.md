---
id: api.correlationidmiddleware
title: CorrelationIdMiddleware
slug: /api/correlationidmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CorrelationIdMiddleware**

# CorrelationIdMiddleware

*Class* · `Spider\Http\Middleware\CorrelationIdMiddleware`

A correlation/request ID for tracing one request across logs, traces, and
the security audit log (roadmap §6). Reuses an incoming X-Request-Id
header when a trusted upstream (a load balancer, another service) already
set one and it looks legitimate; otherwise generates a fresh one.
Attaches the ID to the request as an attribute so anything downstream —
{@see RequestLogMiddleware}, a controller, the audit log — can include it
in its own log context explicitly; this middleware does not mutate the
logger itself; see docs for why (no ambient/global request state).
Positioned first in the pipeline so every other middleware's own logging
already has the attribute available.

## Methods

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#correlationidmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

