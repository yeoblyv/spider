---
id: api.middlewarereference
title: MiddlewareReference
slug: /api/middlewarereference
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MiddlewareReference**

# MiddlewareReference

*Class* · `Spider\Routing\MiddlewareReference`

Resolves route middleware from the application's container when it runs.

## Methods

### `__construct(Psr\Container\ContainerInterface $container, string $serviceId): mixed` {#middlewarereference-__construct}

Refer to a middleware service by its container identifier.

| Parameter | Type | Description |
|---|---|---|
| `$container` | `Psr\Container\ContainerInterface` |  |
| `$serviceId` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When the identifier is empty.
**Since** 1.0.0

### `getServiceId(): string` {#middlewarereference-getserviceid}

Return the identifier that can be stored in a route cache.

**Returns** `string`
**Since** 1.0.0

### `process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface` {#middlewarereference-process}

Invoke the configured service with the current request and handler.

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$handler` | `Psr\Http\Server\RequestHandlerInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Throws** `ContainerExceptionInterface` — When the service cannot be resolved.
**Throws** `\RuntimeException` — When the service is not concrete middleware.
**Since** 1.0.0
