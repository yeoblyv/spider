---
id: api.errormiddleware
title: ErrorMiddleware
slug: /api/errormiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ErrorMiddleware**

# ErrorMiddleware

*Class* · `Spider\Http\Middleware\ErrorMiddleware`

Catches exceptions from downstream middleware and renders an error response.
Application-thrown {@see HttpException}s map to their status code.
Authentication and token failures become 401, authorization failures 403
and validation failures 422; their messages are never shown. Any other
Throwable becomes a 500. A per-status template is used when available,
otherwise a plain-text body is returned. Only a truly unexpected
Throwable is forwarded to $reporter — an HttpException is an expected,
handled condition, not the kind of error an external tracker needs to know about.

## Methods

### `__construct(?array $templates, ?Psr\Log\LoggerInterface $logger, ?Spider\Observability\ErrorReporting\ErrorReporterInterface $reporter, bool $debug): mixed` {#errormiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$templates` | `?array` | e.g. [404 => '/path/404.php', 500 => '/path/500.php'] |
| `$logger` | `?Psr\Log\LoggerInterface` |  |
| `$reporter` | `?Spider\Observability\ErrorReporting\ErrorReporterInterface` |  |
| `$debug` | `bool` | Append the exception class, message and location to the plain-text 500 body (used only when no 500 template exists). Never enable in production. |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#errormiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

