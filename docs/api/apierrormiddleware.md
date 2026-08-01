---
id: api.apierrormiddleware
title: ApiErrorMiddleware
slug: /api/apierrormiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ApiErrorMiddleware**

# ApiErrorMiddleware

*Class* · `Spider\Http\Middleware\Api\ApiErrorMiddleware`

The API pipeline's error boundary: renders exceptions as RFC 7807
`application/problem+json`, in place of {@see \Spider\Http\Middleware\ErrorMiddleware}'s
HTML/text (docs/security-and-api-spec.md §I.6). An unexpected exception's
message, file, and trace go only to the logger — the client gets a
generic "Internal Server Error", never internals or SQL text. Only a
truly unexpected Throwable is forwarded to $reporter — an HttpException
or ValidationException is an expected, handled condition, not the kind of
error an external tracker needs to know about.

## Methods

### `__construct(?Psr\Log\LoggerInterface $log, Spider\Observability\ErrorReporting\ErrorReporterInterface $reporter): mixed` {#apierrormiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$log` | `?Psr\Log\LoggerInterface` |  |
| `$reporter` | `Spider\Observability\ErrorReporting\ErrorReporterInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#apierrormiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

