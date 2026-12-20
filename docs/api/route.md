---
id: api.route
title: Route
slug: /api/route
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Route**

# Route

*Class* · `Spider\Routing\Route`

A single route: HTTP methods, path pattern, handler type and target.
A path pattern is literal text with placeholders: "{name}" matches one
path segment and "{name:regex}" matches the regex, which may contain
braces such as \d{4}. Literal text, including ".", "+" and "(", matches
only itself. Captured parameters are rawurldecode()d before being exposed.

## Methods

### `__construct(array $methods, string $path, Spider\Routing\HandlerType $handlerType, string $target, int $status, ?callable $callback, array $middleware): mixed` {#route-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `array` |  |
| `$path` | `string` |  |
| `$handlerType` | `Spider\Routing\HandlerType` |  |
| `$target` | `string` |  |
| `$status` | `int` |  |
| `$callback` | `?callable` |  |
| `$middleware` | `array` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When the methods or path are invalid.
**Since** 1.0.0

### `file(Spider\Http\HttpMethod|array $methods, string $path, string $file): Spider\Routing\Route` {#route-file}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `Spider\Http\HttpMethod|array` |  |
| `$path` | `string` |  |
| `$file` | `string` |  |

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `redirect(string $path, string $to, int $status): Spider\Routing\Route` {#route-redirect}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |
| `$to` | `string` |  |
| `$status` | `int` |  |

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `callback(Spider\Http\HttpMethod|array $methods, string $path, callable $cb): Spider\Routing\Route` {#route-callback}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `Spider\Http\HttpMethod|array` |  |
| `$path` | `string` |  |
| `$cb` | `callable` |  |

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `controller(Spider\Http\HttpMethod|array $methods, string $path, string $class, string $method): Spider\Routing\Route` {#route-controller}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `Spider\Http\HttpMethod|array` |  |
| `$path` | `string` |  |
| `$class` | `string` |  |
| `$method` | `string` |  |

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `withMiddleware(Psr\Http\Server\MiddlewareInterface $middleware): Spider\Routing\Route` {#route-withmiddleware}

Attach middleware around this route's handler without changing the route.

| Parameter | Type | Description |
|---|---|---|
| `$middleware` | `Psr\Http\Server\MiddlewareInterface` |  |

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `getMiddleware(): array` {#route-getmiddleware}

**Returns** `list<MiddlewareInterface>`
**Since** 1.0.0

### `withPrefix(string $prefix): Spider\Routing\Route` {#route-withprefix}

Rebase the route onto a group prefix without changing the original.

| Parameter | Type | Description |
|---|---|---|
| `$prefix` | `string` |  |

**Returns** `Spider\Routing\Route`
**Throws** `\InvalidArgumentException` — When the prefixed path is not a valid pattern.
**Since** 1.0.0

### `match(string $method, string $uri): ?array` {#route-match}

Return decoded path parameters when the route matches, without storing request state. GET routes also handle HEAD requests.

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$uri` | `string` |  |

**Returns** `array<string, string|null>|null`
**Since** 1.0.0

### `getPath(): string` {#route-getpath}

The fully resolved path pattern, including any group prefix.

**Returns** `string`
**Since** 1.0.0

### `getMethods(): array` {#route-getmethods}

**Returns** `non-empty-list<HttpMethod>`
**Since** 1.0.0

### `getHandlerType(): Spider\Routing\HandlerType` {#route-gethandlertype}

**Returns** `Spider\Routing\HandlerType`
**Since** 1.0.0

### `getTarget(): string` {#route-gettarget}

**Returns** `string`
**Since** 1.0.0

### `getStatus(): int` {#route-getstatus}

**Returns** `int`
**Since** 1.0.0

### `getCallback(): mixed` {#route-getcallback}

**Returns** `callable|null`
**Since** 1.0.0

### `matchesPath(string $uri): bool` {#route-matchespath}

| Parameter | Type | Description |
|---|---|---|
| `$uri` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `getHttpMethods(): array` {#route-gethttpmethods}

**Returns** `list<string>` — Method names, with HEAD whenever GET is allowed.
**Since** 1.0.0

