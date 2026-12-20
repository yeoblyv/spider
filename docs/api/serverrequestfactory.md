---
id: api.serverrequestfactory
title: ServerRequestFactory
slug: /api/serverrequestfactory
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ServerRequestFactory**

# ServerRequestFactory

*Class* · `Spider\Http\Factory\ServerRequestFactory`

Builds a {@see ServerRequest} either explicitly or from PHP's superglobals.

## Methods

### `__construct(?Spider\Http\TrustedProxies $trustedProxies): mixed` {#serverrequestfactory-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$trustedProxies` | `?Spider\Http\TrustedProxies` | Proxies whose X-Forwarded-For and X-Forwarded-Proto headers are believed; none by default, so those headers are ignored unless the direct peer is listed. |

**Returns** `mixed`
**Since** 1.0.0

### `createServerRequest(string $method, mixed $uri, array $serverParams): Psr\Http\Message\ServerRequestInterface` {#serverrequestfactory-createserverrequest}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$uri` | `mixed` |  |
| `$serverParams` | `array` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `fromGlobals(): Psr\Http\Message\ServerRequestInterface` {#serverrequestfactory-fromglobals}

Build a request from $_SERVER, $_GET, $_POST, $_COOKIE, $_FILES and the raw request body. This is the one place these superglobals are read.

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Throws** `BadRequestHttpException` — When the request target, Host header or another request field is malformed.
**Since** 1.0.0

### `fromArrays(array $server, array $query, array $parsedBody, array $cookies, array $files, ?Psr\Http\Message\StreamInterface $body): Psr\Http\Message\ServerRequestInterface` {#serverrequestfactory-fromarrays}

Build a request from explicit server parameters and request data, in the shape PHP exposes them through its superglobals. Paths that start with '/' are kept verbatim: no slash collapsing and no dot-segment removal, so routing sees the same path an upstream proxy saw. An absolute-form target ('http://host/path') supplies the host. Any other target, and a Host value that is not a valid host name or IP literal with an optional port in 1..65535, is rejected.

| Parameter | Type | Description |
|---|---|---|
| `$server` | `array` | Server parameters, as in $_SERVER. |
| `$query` | `array` | Query parameters, as in $_GET. |
| `$parsedBody` | `array` | Form fields, as in $_POST; used only for form-encoded POST requests. |
| `$cookies` | `array` | Cookies, as in $_COOKIE. |
| `$files` | `array` | Uploaded files, as in $_FILES. |
| `$body` | `?Psr\Http\Message\StreamInterface` | Raw request body; empty when omitted. |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Throws** `BadRequestHttpException` — When the request target, Host header or another request field is malformed.
**Since** 1.0.0

