---
id: api.requestlogmiddleware
title: RequestLogMiddleware
slug: /api/requestlogmiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RequestLogMiddleware**

# RequestLogMiddleware

*Class* · `Spider\Http\Middleware\RequestLogMiddleware`

Logs one line per request with method, path, response size and duration.
The log level is derived from the response status; requests slower than the
configured threshold are raised to NOTICE.

## Methods

### `__construct(Psr\Log\LoggerInterface $logger, int $slowThresholdMs): mixed` {#requestlogmiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$logger` | `Psr\Log\LoggerInterface` |  |
| `$slowThresholdMs` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#requestlogmiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

