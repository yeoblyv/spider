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

### `__construct(int $methods, string $path, int $handlerType, string $target, int $status, ?callable $callback): mixed` {#route-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `int` |  |
| `$path` | `string` |  |
| `$handlerType` | `int` |  |
| `$target` | `string` |  |
| `$status` | `int` |  |
| `$callback` | `?callable` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When the path is not a valid pattern: an unterminated or empty placeholder, a repeated parameter name, or a constraint that is not a valid regular expression.
**Since** 1.0.0

### `file(int $methods, string $path, string $file): Spider\Routing\Route` {#route-file}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `int` |  |
| `$path` | `string` |  |
| `$file` | `string` |  |

**Returns** `Spider\Routing\Route`
**Throws** `\InvalidArgumentException` — When the path is not a valid pattern.
**Since** 1.0.0

### `redirect(string $path, string $to, int $status): Spider\Routing\Route` {#route-redirect}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |
| `$to` | `string` |  |
| `$status` | `int` |  |

**Returns** `Spider\Routing\Route`
**Throws** `\InvalidArgumentException` — When the path is not a valid pattern.
**Since** 1.0.0

### `callback(int $methods, string $path, callable $cb): Spider\Routing\Route` {#route-callback}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `int` |  |
| `$path` | `string` |  |
| `$cb` | `callable` |  |

**Returns** `Spider\Routing\Route`
**Throws** `\InvalidArgumentException` — When the path is not a valid pattern.
**Since** 1.0.0

### `controller(int $methods, string $path, string $class, string $method): Spider\Routing\Route` {#route-controller}

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `int` |  |
| `$path` | `string` |  |
| `$class` | `string` |  |
| `$method` | `string` |  |

**Returns** `Spider\Routing\Route`
**Throws** `\InvalidArgumentException` — When the path is not a valid pattern.
**Since** 1.0.0

### `middleware(Psr\Http\Server\MiddlewareInterface $middleware): Spider\Routing\Route` {#route-middleware}

Attach middleware that runs only around this route, innermost around the final handler.

| Parameter | Type | Description |
|---|---|---|
| `$middleware` | `Psr\Http\Server\MiddlewareInterface` |  |

**Returns** `Spider\Routing\Route`
**Since** 1.0.0

### `getMiddleware(): array` {#route-getmiddleware}

**Returns** `MiddlewareInterface[]`
**Since** 1.0.0

### `withPrefix(string $prefix): Spider\Routing\Route` {#route-withprefix}

Rebase the route onto a group prefix; called by {@see RouteCollection::group()} only.

| Parameter | Type | Description |
|---|---|---|
| `$prefix` | `string` |  |

**Returns** `Spider\Routing\Route`
**Throws** `\InvalidArgumentException` — When the prefixed path is not a valid pattern.
**Since** 1.0.0

### `matches(string $method, string $uri): bool` {#route-matches}

Whether the route allows the upper-case method and its pattern matches the path; captures the path parameters on a match. HEAD matches only a route with the HEAD flag; {@see Router::match()} falls back to GET.

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$uri` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `getPath(): string` {#route-getpath}

The fully resolved path pattern, including any group prefix already applied via {@see withPrefix()}.

**Returns** `string`
**Since** 1.0.0

### `getParams(): array` {#route-getparams}

**Returns** `array<string, string|null>`
**Since** 1.0.0

### `getHandlerType(): int` {#route-gethandlertype}

**Returns** `int`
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

**Returns** `string[]` — e.g. ['GET','POST']
**Since** 1.0.0

### `dispatch(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface` {#route-dispatch}

Self-dispatch for non-controller handler types. CONTROLLER routes are handled by {@see Dispatcher} and intentionally throw here.

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

