---
id: architecture.kernel
title: Kernel
slug: /architecture/kernel
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Kernel**

# Kernel

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)

Spider has no single `Kernel` class. The application's `Public/index.php` (the HTTP front controller) builds a PSR-15 middleware pipeline directly from an ordered array and hands it to `Spider\Http\Middleware\MiddlewareQueue`, which is what turns a PSR-7 `ServerRequestInterface` into a `ResponseInterface` [R1]. `bin/spider` is the equivalent entry point for CLI commands, sharing the same container.

## On this page

- [Overview](#overview)
- [Two pipelines, never both](#two-pipelines-never-both)
- [Pipeline assembly and ordering](#pipeline-assembly-and-ordering)
- [See also](#see-also)
- [References](#references)

---

## Overview

<!-- FIGURE: replace with docs/assets/pipeline.svg -->
```text
ServerRequestFactory::fromGlobals()
        │
        ▼
MiddlewareQueue: CorrelationId → Tracing → RequestLog → SecurityHeaders
        → [Csrf|Frame|Cors|ApiError|...] → RoutingMiddleware
        │
        ▼
Dispatcher → controller/closure/server handler → ResponseInterface
        │
        ▼
ResponseEmitter (writes status/headers/body to the real response)
```

`RoutingMiddleware` is the last entry: it resolves the matched route via `Router`, dispatches it through `Dispatcher`, and returns the resulting response back up through every middleware that wraps it — each middleware can inspect/modify the response on the way out, which is how `SecurityHeadersMiddleware` and `FrameMiddleware` attach headers or wrap HTML around whatever the route produced.

## Request construction

`ServerRequestFactory::fromGlobals()` builds the request from PHP's superglobals before any middleware runs; `fromArrays()` does the same from explicit arrays and is what tests use.

- **Paths are kept as written.** A request target that starts with `/` becomes the path without dot-segment removal or merging of inner slashes: `/a//b` and `/time/12:30` are routed as they are. `Uri::getPath()`, which routing and the middleware read, reduces leading slashes to one, so `//admin` and `///x` are routed as `/admin` and `/x` (nginx and Apache merge them the same way by default), while the URI's string form keeps them.
- **Absolute-form targets** (`http://host/path`) are accepted; their authority replaces the `Host` header.
- **Malformed input is a 400.** Any other target (for example `*`), a `Host` value that is not a host name or IP literal with an optional port in 1..65535, a method that is not an RFC 9110 token, a header value with control characters other than HTAB, and an unknown upload error code raise `BadRequestHttpException`. The front controller answers it with a plain-text `400 Bad Request` and logs only the fixed exception message.
- **Protocol version.** `SERVER_PROTOCOL` (`HTTP/1.0`, `HTTP/2.0`) sets the request's protocol version; a missing or malformed value leaves `1.1`.
- **IPv6 hosts** such as `[::1]:8080` are accepted and keep their brackets in the URI.
- **Base path.** The directory of `SCRIPT_NAME` is stripped from the path only when `SCRIPT_NAME` is a `.php` front controller and the path starts with that directory on a segment boundary. Under the built-in server, static files in subdirectories of `Public/` therefore keep their path.
- **Authorization fallbacks.** When `HTTP_AUTHORIZATION` is missing, the header is taken from `REDIRECT_HTTP_AUTHORIZATION` (Apache with PHP-FPM after a rewrite), then built from `PHP_AUTH_USER`/`PHP_AUTH_PW` (Basic) or `PHP_AUTH_DIGEST` (Digest).
- `X-Forwarded-Proto` handling is unchanged; trusting proxy headers is configured separately.

## Two pipelines, never both

`index.php` inspects the request path once, before building anything: a path starting with `/api/` gets the API pipeline; everything else gets the web pipeline. Only one is ever constructed per request — the API pipeline never touches session/CSRF/CSP, and the web pipeline never resolves the database-backed rate limiter the API pipeline needs, so neither pays for the other's dependencies.

| | Web pipeline | API pipeline |
|---|---|---|
| Session, CSRF, CSP | Yes | No — stateless, token-authenticated |
| Error format | HTML/text via `ErrorMiddleware` | RFC 7807 `application/problem+json` via `ApiErrorMiddleware` |
| Body parsing | Form-encoded, framework-native | `JsonBodyMiddleware` (size + depth limits) |
| Rate limiting | No | `RateLimitMiddleware`, `/api/v1/health` excepted |

## Pipeline assembly and ordering

Order is load-bearing, not cosmetic — it has been the source of real bugs (see `CHANGELOG.md`'s Fixed section for two: `SecurityHeadersMiddleware` sitting below `ErrorMiddleware` shipped error responses with no security headers, and `RoutingMiddleware` never calling `next()` made everything after it in the array unreachable). The rule both pipelines follow:

1. **Correlation/tracing/logging wrap everything.** `CorrelationIdMiddleware` and `TracingMiddleware` run first so every later middleware and the application code itself can read the request/trace ID (`TracingMiddleware` is [experimental](./stability.md) and is added only when `OTEL_EXPORTER_OTLP_ENDPOINT` is set); `RequestLogMiddleware` needs to see the final response, so it also has to wrap what comes after it.
2. **Anything that post-processes the response sits above error handling.** `SecurityHeadersMiddleware` and `FrameMiddleware` (web) or `SecurityHeadersMiddleware` and `CorsMiddleware` (API) add headers/wrapping *after* calling `next()` — if they sat below the error middleware, a caught exception's response would skip them entirely.
3. **Error handling sits above whatever it needs to catch** — CSRF checks and routing, on the web side; JSON body parsing, rate limiting, and routing, on the API side.

Every service the pipeline needs (`Tracer`, `LoggerInterface`, `Router`, `Dispatcher`, …) is resolved once from the container the application's `bootstrap.php` builds and returns. `Public/index.php` holds only the two pipeline arrays and request/response handling that has no CLI equivalent; everything else lives in `bootstrap.php`, so `bin/spider` gets identical wiring. Both entry points first require Composer's autoloader, then `$di = require dirname(__DIR__) . '/bootstrap.php';`.

## See also

- [Container](./container.md)
- [Routing](./routing.md)

## References

- [R1]: ./container.md#overview "Container — Overview"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
