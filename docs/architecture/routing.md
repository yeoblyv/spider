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
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)

Routes are declared explicitly in the application's `bootstrap.php` (there is no filesystem/attribute-based route discovery). `RoutingMiddleware`, the last entry in both pipelines [R1], is the only place a `RouteCollection` is queried at request time: it calls `Router::match()` to find the route, then hands it to `Dispatcher` to invoke.

## On this page

- [Overview](#overview)
- [Declaring routes](#declaring-routes)
- [Path patterns](#path-patterns)
- [Groups and prefixes](#groups-and-prefixes)
- [Handler types](#handler-types)
- [HEAD and OPTIONS](#head-and-options)
- [Route caching](#route-caching)
- [See also](#see-also)
- [References](#references)

---

## Overview

`RouteCollection` holds every registered `Route`. `Router` implements `RouterInterface`; `Router::match(string $method, string $path): ?RouteMatch` returns the matching route and its decoded parameters, or `null`. A HEAD request falls back to the `GET` route when no explicit HEAD route matches (see [HEAD and OPTIONS](#head-and-options)). `RouteMatch::getParams()` holds the parameters captured for that request; the `Route` never stores request state.

## Declaring routes

```php title="bootstrap.php"
$routes->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'index'));
```

`Route` has one constructor plus four static factories, one per handler type:

`HttpMethod` is a string-backed enum. Pass one case or a non-empty list of cases to `controller()`, `callback()` or `file()`, for example `[HttpMethod::GET, HttpMethod::POST]`. `HandlerType` is also a string-backed enum with `Controller`, `Callback`, `File` and `Redirect` cases. `Route` definitions are immutable: `withPrefix()` and `withMiddleware()` return new routes.
`Route::redirect()` registers every supported method, including HEAD and OPTIONS.

| Factory | Handler |
|---|---|
| `Route::controller($methods, $path, $class, $method)` | Invokes `$class::$method($request)`, autowired through the container. |
| `Route::callback($methods, $path, $callback)` | Invokes a closure directly — not cacheable, see below. |
| `Route::file($methods, $path, $file)` | Includes a plain PHP script (`Public/login.php`-style handlers). |
| `Route::redirect($path, $to, $status = 302)` | An HTTP redirect, no handler code at all. |

## Path patterns

A path pattern is literal text with placeholders. Literal text matches only itself: `.`, `+`, `(` and every other character are not regex syntax, so `/feed.xml` does not match `/feedXxml`. The whole path must match, and a trailing slash is not implied: `/users` does not match `/users/`.

| Placeholder | Matches |
|---|---|
| `{id}` | One path segment: one or more characters other than `/`. |
| `{year:\d{4}}` | The regex after the colon. It ends at the `}` that closes the opening brace, so it may use quantifiers like `{4}`. |
| `{path:.+}` | Any regex, including one that crosses `/`. |

The name starts with a letter or `_` and continues with letters, digits or `_`. A `{` that does not start a placeholder this way is literal text. Inside a constraint, a brace in a character class (`[^}]`) or escaped (`\}`) does not close the placeholder, and groups such as `(json|xml)` and a `#` are allowed. Each parameter is read by name, so groups inside a constraint do not shift the values of later parameters. Captured values are percent-decoded before `RouteMatch::getParams()` returns them.

An invalid pattern throws `InvalidArgumentException` when the route is created or its group prefix is applied: an unterminated or empty placeholder, a parameter name used twice, or a constraint PCRE cannot compile. The message names the route path and the reason. A route cache written by an earlier release that holds such a pattern fails to load with the usual "Run route:clear" message.

## Groups and prefixes

`RouteCollection::group(string $prefix, callable $callback, array $middleware = [])` registers a batch of routes under a shared path prefix and an additional set of middleware applied only to that group — this is how `/api/v1` gets its own routes without duplicating the prefix on every one:

```php title="bootstrap.php"
$routes->group('/api/v1', function (RouteCollection $api) {
    $api->add(Route::controller(HttpMethod::GET, '/health', HealthController::class, 'health'));
    $api->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'api'));
});
```

A route can carry its own middleware via `Route::withMiddleware(MiddlewareInterface ...$middleware)`. Keep the returned route when adding it to a collection; the original is unchanged. The middleware runs in addition to whatever the enclosing group and pipeline apply.

## Handler types

`Dispatcher::dispatch(RouteMatch $match, ServerRequestInterface $request): ResponseInterface` invokes the handler selected by `HandlerType`. `Controller` resolves the controller class through the container and calls the named method; `Callback` invokes the stored closure with the request and captured parameters; `File` includes a plain PHP file with `$request` and `$params` available; `Redirect` builds a redirect response. `RoutingMiddleware` depends on `RouterInterface` and `DispatcherInterface`.

## HEAD and OPTIONS

GET routes also answer HEAD, and a routed path without an explicit OPTIONS route answers a plain OPTIONS request automatically. Register `HttpMethod::HEAD` or `HttpMethod::OPTIONS` for a dedicated handler.

- **HEAD.** `Router::match('HEAD', $path)` returns a `RouteMatch` for a dedicated `HttpMethod::HEAD` route if there is one, otherwise for the `GET` route. `RoutingMiddleware` runs it with its middleware and returns its status and headers with an empty body, so uptime monitors and load balancers that probe with HEAD get the same status as a `GET`. `StaticMiddleware` serves files for HEAD the same way, `Content-Length` included. The front controller passes `false` as the second argument of `ResponseEmitter::emit()` for HEAD requests, so error pages rendered for them are not sent either.
- **OPTIONS.** A plain OPTIONS request on a path that a route matches gets `204 No Content` with an `Allow` header, unless a route registered with `HttpMethod::OPTIONS` handles it. On a path no route matches it gets 404. In the API pipeline, `CorsMiddleware` answers CORS preflight requests (OPTIONS with `Access-Control-Request-Method`) before routing, so only plain OPTIONS requests reach `RoutingMiddleware`.

`Router::getAllowedMethods($path)` builds the `Allow` header for OPTIONS and for `405 Method Not Allowed`: the methods of every route whose pattern matches the path, plus `OPTIONS`, and `HEAD` when `GET` is allowed, sorted alphabetically and joined with `, `. A path served only by a `GET` route answers:

```http
HTTP/1.1 204 No Content
Allow: GET, HEAD, OPTIONS
```

## Route caching

[RouteCache](../api/routecache.md) stores the built route table through PSR-16. Use a [MiddlewareReference](../api/middlewarereference.md) for middleware on cacheable routes and groups. Pass the application's container when loading the snapshot. The cache keeps each service identifier in execution order and the request resolves the service from the container.

```php
use Spider\Http\HttpMethod;
use Spider\Routing\MiddlewareReference;
use Spider\Routing\Route;
use Spider\Routing\RouteCache;

// Register account.policy as a PSR-15 middleware service in $container.
$routes->add(
    Route::controller(HttpMethod::GET, '/account', AccountController::class, 'index')
        ->withMiddleware(new MiddlewareReference($container, 'account.policy'))
);

$routeCache = new RouteCache($cache, $container);
```

Pass references for group middleware through the third argument of `RouteCollection::group()`. `route:cache` rejects callback routes and directly attached middleware instances before writing a snapshot. Direct instances still work on uncached routes.

In the skeleton, `RouteCollection::class` is the live route table: the application's routes plus those plugins add in `boot()`. `route:cache` and `container:cache` snapshot that table after the plugins have booted, and only `Router` reads the snapshot, so plugin routes are cached like application routes.

The v3 snapshot stores method names and handler enum values. Earlier snapshots are ignored, so the application rebuilds routes from its definitions after upgrading. Run `php bin/spider route:clear` to remove the current, v2 and legacy formats, then `php bin/spider route:cache` to rebuild. Rebuild the cache after changing route middleware registrations.

## See also

- [Kernel](./kernel.md)
- [Container](./container.md)

## References

- [R1]: ./kernel.md#pipeline-assembly-and-ordering "Kernel — Pipeline assembly and ordering"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
