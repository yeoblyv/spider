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
Percent-encoding is applied to path/query/fragment on construction and on
every with*() call so an instance is always safe to re-emit with
__toString(); an already-percent-encoded sequence is never re-encoded.

## Methods

### `__construct(string $uri): mixed` {#uri-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$uri` | `string` |  |

**Returns** `mixed`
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
**Since** 1.0.0

### `withUserInfo(string $user, ?string $password): Psr\Http\Message\UriInterface` {#uri-withuserinfo}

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

