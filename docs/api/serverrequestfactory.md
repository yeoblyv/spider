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

### `createServerRequest(string $method, mixed $uri, array $serverParams): Psr\Http\Message\ServerRequestInterface` {#serverrequestfactory-createserverrequest}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$uri` | `mixed` |  |
| `$serverParams` | `array` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `fromGlobals(): Psr\Http\Message\ServerRequestInterface` {#serverrequestfactory-fromglobals}

Build a request from $_SERVER, $_GET, $_POST, $_COOKIE, $_FILES, and the raw request body — the one place these superglobals are read.

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

