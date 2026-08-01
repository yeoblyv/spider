---
id: architecture.routing
title: Routing
slug: /architecture/routing
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Routing**

# Routing

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.2-777bb4)

Routes are declared explicitly in `bootstrap.php` (there is no filesystem/attribute-based route discovery). `RoutingMiddleware`, the last entry in both pipelines [R1], is the only place a `RouteCollection` is queried at request time: it calls `Router::match()` to find the route, then hands it to `Dispatcher` to invoke.

## On this page

- [Overview](#overview)
- [Declaring routes](#declaring-routes)
- [Groups and prefixes](#groups-and-prefixes)
- [Handler types](#handler-types)
- [Route caching](#route-caching)
- [See also](#see-also)
- [References](#references)

---

## Overview

`RouteCollection` holds every registered `Route`; `Router::match(string $method, string $path): ?Route` walks it and returns the first route whose path pattern and HTTP method both match, or `null`. A path segment like `/users/{id}` captures `id` as a route parameter, available from the matched `Route::getParams()`.

## Declaring routes

```php title="bootstrap.php"
$routes->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'index'));
```

`Route` has one constructor plus four static factories, one per handler type:

| Factory | Handler |
|---|---|
| `Route::controller($methods, $path, $class, $method)` | Invokes `$class::$method($request)`, autowired through the container. |
| `Route::callback($methods, $path, $callback)` | Invokes a closure directly — not cacheable, see below. |
| `Route::file($methods, $path, $file)` | Includes a plain PHP script (`Public/login.php`-style handlers). |
| `Route::redirect($path, $to, $status = 302)` | An HTTP redirect, no handler code at all. |

## Groups and prefixes

`RouteCollection::group(string $prefix, callable $callback, array $middleware = [])` registers a batch of routes under a shared path prefix and an additional set of middleware applied only to that group — this is how `/api/v1` gets its own routes without duplicating the prefix on every one:

```php title="bootstrap.php"
$routes->group('/api/v1', function (RouteCollection $api) {
    $api->add(Route::controller(HttpMethod::GET, '/health', HealthController::class, 'health'));
    $api->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'api'));
});
```

A route can also carry its own middleware directly via `Route::middleware(MiddlewareInterface ...$middleware)`, run in addition to whatever the enclosing group and pipeline already apply.

## Handler types

`Route::dispatch(ServerRequestInterface $request): ResponseInterface` switches on `HandlerType` to decide how to produce a response — `CONTROLLER` resolves the controller class through the container and calls the named method; `CALLBACK` invokes the stored closure; `SERVER` includes a plain PHP file; `REDIRECT` builds a redirect response directly, no handler invocation at all.

## Route caching

`RouteCache` (a PSR-16-backed snapshot, see `Spider\Routing\RouteCache`) persists the *built* `RouteCollection` so production doesn't reconstruct it from `bootstrap.php` on every request. `RouteCache` explicitly rejects a `CALLBACK` route with a clear error — a closure is code, not data, and has no general serialization; convert it to a controller action before caching. `route:cache`/`route:clear` manage the snapshot from the CLI.

## See also

- [Kernel](./kernel.md)
- [Container](./container.md)

## References

- [R1]: ./kernel.md#pipeline-assembly-and-ordering "Kernel — Pipeline assembly and ordering"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
