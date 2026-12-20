---
id: api.serverrequest
title: ServerRequest
slug: /api/serverrequest
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ServerRequest**

# ServerRequest

*Class* · `Spider\Http\Message\ServerRequest`

## Methods

### `__construct(string $method, Psr\Http\Message\UriInterface $uri, ?Psr\Http\Message\StreamInterface $body, array $serverParams): mixed` {#serverrequest-__construct}

When $uri has a host, the request starts with a Host header built from it (host, plus ':port' for a non-standard port).

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$uri` | `Psr\Http\Message\UriInterface` |  |
| `$body` | `?Psr\Http\Message\StreamInterface` |  |
| `$serverParams` | `array` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $method is not an RFC 9110 token, or the URI's host cannot be used as a Host header value.
**Since** 1.0.0

### `getRequestTarget(): string` {#serverrequest-getrequesttarget}

**Returns** `string`
**Since** 1.0.0

### `withRequestTarget(string $requestTarget): Psr\Http\Message\RequestInterface` {#serverrequest-withrequesttarget}

| Parameter | Type | Description |
|---|---|---|
| `$requestTarget` | `string` |  |

**Returns** `Psr\Http\Message\RequestInterface`
**Since** 1.0.0

### `getMethod(): string` {#serverrequest-getmethod}

**Returns** `string`
**Since** 1.0.0

### `withMethod(string $method): Psr\Http\Message\RequestInterface` {#serverrequest-withmethod}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |

**Returns** `Psr\Http\Message\RequestInterface`
**Throws** `\InvalidArgumentException` — When $method is not an RFC 9110 token.
**Since** 1.0.0

### `getUri(): Psr\Http\Message\UriInterface` {#serverrequest-geturi}

**Returns** `Psr\Http\Message\UriInterface`
**Since** 1.0.0

### `withUri(Psr\Http\Message\UriInterface $uri, bool $preserveHost): Psr\Http\Message\RequestInterface` {#serverrequest-withuri}

Unless the host is preserved, a URI with a host replaces the Host header and moves it to the front.

| Parameter | Type | Description |
|---|---|---|
| `$uri` | `Psr\Http\Message\UriInterface` |  |
| `$preserveHost` | `bool` |  |

**Returns** `Psr\Http\Message\RequestInterface`
**Throws** `\InvalidArgumentException` — When the URI's host cannot be used as a Host header value.
**Since** 1.0.0

### `getServerParams(): array` {#serverrequest-getserverparams}

**Returns** `array<string, mixed>`
**Since** 1.0.0

### `getCookieParams(): array` {#serverrequest-getcookieparams}

**Returns** `array<string, mixed>`
**Since** 1.0.0

### `withCookieParams(array $cookies): Psr\Http\Message\ServerRequestInterface` {#serverrequest-withcookieparams}

| Parameter | Type | Description |
|---|---|---|
| `$cookies` | `array` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `getQueryParams(): array` {#serverrequest-getqueryparams}

**Returns** `array<string, mixed>`
**Since** 1.0.0

### `withQueryParams(array $query): Psr\Http\Message\ServerRequestInterface` {#serverrequest-withqueryparams}

| Parameter | Type | Description |
|---|---|---|
| `$query` | `array` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `getUploadedFiles(): array` {#serverrequest-getuploadedfiles}

**Returns** `array<string, mixed>`
**Since** 1.0.0

### `withUploadedFiles(array $uploadedFiles): Psr\Http\Message\ServerRequestInterface` {#serverrequest-withuploadedfiles}

| Parameter | Type | Description |
|---|---|---|
| `$uploadedFiles` | `array` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `getParsedBody(): object|array|null` {#serverrequest-getparsedbody}

**Returns** `array<string, mixed>|object|null`
**Since** 1.0.0

### `withParsedBody(mixed $data): Psr\Http\Message\ServerRequestInterface` {#serverrequest-withparsedbody}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `array<string,mixed>|object|null` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `getAttributes(): array` {#serverrequest-getattributes}

**Returns** `array<string, mixed>`
**Since** 1.0.0

### `getAttribute(string $name, mixed $default): mixed` {#serverrequest-getattribute}

An attribute set to null is returned as null, not replaced by $default.

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$default` | `mixed` |  |

**Returns** `mixed`
**Since** 1.0.0

### `withAttribute(string $name, mixed $value): Psr\Http\Message\ServerRequestInterface` {#serverrequest-withattribute}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `mixed` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `withoutAttribute(string $name): Psr\Http\Message\ServerRequestInterface` {#serverrequest-withoutattribute}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `Psr\Http\Message\ServerRequestInterface`
**Since** 1.0.0

### `getProtocolVersion(): string` {#serverrequest-getprotocolversion}

**Returns** `string`
**Since** 1.0.0

### `withProtocolVersion(string $version): static` {#serverrequest-withprotocolversion}

| Parameter | Type | Description |
|---|---|---|
| `$version` | `string` |  |

**Returns** `static`
**Since** 1.0.0

### `getHeaders(): array` {#serverrequest-getheaders}

**Returns** `array<string, string[]>`
**Since** 1.0.0

### `hasHeader(string $name): bool` {#serverrequest-hasheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `getHeader(string $name): array` {#serverrequest-getheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string[]`
**Since** 1.0.0

### `getHeaderLine(string $name): string` {#serverrequest-getheaderline}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `withHeader(string $name, mixed $value): static` {#serverrequest-withheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `string|string[]` |  |

**Returns** `static`
**Throws** `\InvalidArgumentException` — When $name is not a valid header name, or a value is not a string or contains a control character other than HTAB.
**Since** 1.0.0

### `withAddedHeader(string $name, mixed $value): static` {#serverrequest-withaddedheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `string|string[]` |  |

**Returns** `static`
**Throws** `\InvalidArgumentException` — When $name is not a valid header name, or a value is not a string or contains a control character other than HTAB.
**Since** 1.0.0

### `withoutHeader(string $name): static` {#serverrequest-withoutheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `static`
**Since** 1.0.0

### `getBody(): Psr\Http\Message\StreamInterface` {#serverrequest-getbody}

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

### `withBody(Psr\Http\Message\StreamInterface $body): static` {#serverrequest-withbody}

| Parameter | Type | Description |
|---|---|---|
| `$body` | `Psr\Http\Message\StreamInterface` |  |

**Returns** `static`
**Since** 1.0.0

