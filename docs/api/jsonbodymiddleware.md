---
id: api.jsonbodymiddleware
title: JsonBodyMiddleware
slug: /api/jsonbodymiddleware
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **JsonBodyMiddleware**

# JsonBodyMiddleware

*Class* · `Spider\Http\Middleware\Api\JsonBodyMiddleware`

Parses a `application/json` request body into the parsed body, with a
maximum size and nesting depth enforced before/during parsing
(docs/security-and-api-spec.md §I.1). A request whose body is some other
content type passes through untouched — this middleware only concerns
itself with JSON.

## Methods

### `__construct(int $maxBodyBytes, int $maxDepth): mixed` {#jsonbodymiddleware-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$maxBodyBytes` | `int` |  |
| `$maxDepth` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#jsonbodymiddleware-process}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

