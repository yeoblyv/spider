---
id: api.uri
title: Uri
slug: /api/uri
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Uri**

# Uri

*Class* · `Spider\Http\Message\Uri`

PSR-7 URI value object (RFC 3986).
Percent-encoding is applied to user info, path, query and fragment on
construction and on every with*() call so an instance is always safe to
re-emit with __toString(); an already-percent-encoded sequence is never
re-encoded. The scheme and host are validated instead: a value that is not
an RFC 3986 scheme, reg-name or bracketed IPv6 literal is rejected.

## Methods

### `__construct(string $uri): mixed` {#uri-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$uri` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $uri cannot be parsed, or its scheme, host or port is invalid.
**Since** 1.0.0

### `getScheme(): string` {#uri-getscheme}

**Returns** `string`
**Since** 1.0.0

### `getAuthority(): string` {#uri-getauthority}

**Returns** `string`
**Since** 1.0.0

### `getUserInfo(): string` {#uri-getuserinfo}

**Returns** `string`
**Since** 1.0.0

### `getHost(): string` {#uri-gethost}

**Returns** `string`
**Since** 1.0.0

### `getPort(): ?int` {#uri-getport}

**Returns** `?int`
**Since** 1.0.0

### `getPath(): string` {#uri-getpath}

The path, with leading slashes reduced to one: a path such as '//evil.example/x' used on its own (in a redirect, for example) would otherwise read as a network-path reference to another host. The string form keeps the path as given when the URI has an authority.

**Returns** `string`
**Since** 1.0.0

### `getQuery(): string` {#uri-getquery}

**Returns** `string`
**Since** 1.0.0

### `getFragment(): string` {#uri-getfragment}

**Returns** `string`
**Since** 1.0.0

### `withScheme(string $scheme): Psr\Http\Message\UriInterface` {#uri-withscheme}

| Parameter | Type | Description |
|---|---|---|
| `$scheme` | `string` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Throws** `\InvalidArgumentException` — When $scheme is neither empty nor an RFC 3986 scheme (a letter followed by letters, digits, '+', '-' or '.').
**Since** 1.0.0

### `withUserInfo(string $user, ?string $password): Psr\Http\Message\UriInterface` {#uri-withuserinfo}

Characters outside unreserved and sub-delims (and ':' in the password) are percent-encoded; existing percent-encoded sequences are kept.

| Parameter | Type | Description |
|---|---|---|
| `$user` | `string` |  |
| `$password` | `?string` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Since** 1.0.0

### `withHost(string $host): Psr\Http\Message\UriInterface` {#uri-withhost}

| Parameter | Type | Description |
|---|---|---|
| `$host` | `string` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Throws** `\InvalidArgumentException` — When $host is neither empty, a bracketed IPv6 literal, nor a reg-name of unreserved, sub-delims and percent-encoded characters.
**Since** 1.0.0

### `withPort(?int $port): Psr\Http\Message\UriInterface` {#uri-withport}

| Parameter | Type | Description |
|---|---|---|
| `$port` | `?int` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Since** 1.0.0

### `withPath(string $path): Psr\Http\Message\UriInterface` {#uri-withpath}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Since** 1.0.0

### `withQuery(string $query): Psr\Http\Message\UriInterface` {#uri-withquery}

| Parameter | Type | Description |
|---|---|---|
| `$query` | `string` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Since** 1.0.0

### `withFragment(string $fragment): Psr\Http\Message\UriInterface` {#uri-withfragment}

| Parameter | Type | Description |
|---|---|---|
| `$fragment` | `string` |  |

**Returns** `Psr\Http\Message\UriInterface`
**Since** 1.0.0

### `__toString(): string` {#uri-__tostring}

**Returns** `string`
**Since** 1.0.0

