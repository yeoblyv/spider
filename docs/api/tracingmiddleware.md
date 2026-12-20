---
id: api.tracingmiddleware
title: TracingMiddleware
slug: /api/tracingmiddleware
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **TracingMiddleware**

# TracingMiddleware

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Http\Middleware\TracingMiddleware`

Starts a root span for the request, continuing an incoming W3C
`traceparent` when it is valid and came through a trusted proxy
({@see TrustedUpstream}), or starting a fresh trace otherwise,
and always ends/exports it — even when a downstream throws, since a span
for a failed request is at least as valuable as one for a successful one.
Positioned after {@see CorrelationIdMiddleware} so the span can carry the
same correlation ID other logs use.

## Methods

### `__construct(Spider\Observability\Tracing\Tracer $tracer): mixed` {#tracingmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$tracer` | `Spider\Observability\Tracing\Tracer` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#tracingmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

