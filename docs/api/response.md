---
id: api.response
title: Response
slug: /api/response
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Response**

# Response

*Class* · `Spider\Http\Message\Response`

## Methods

### `__construct(int $status, ?Psr\Http\Message\StreamInterface $body): mixed` {#response-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$status` | `int` |  |
| `$body` | `?Psr\Http\Message\StreamInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `getStatusCode(): int` {#response-getstatuscode}

**Returns** `int`
**Since** 1.0.0

### `withStatus(int $code, string $reasonPhrase): Psr\Http\Message\ResponseInterface` {#response-withstatus}

An empty $reasonPhrase selects the standard phrase for $code, if any.

| Parameter | Type | Description |
|---|---|---|
| `$code` | `int` |  |
| `$reasonPhrase` | `string` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Throws** `\InvalidArgumentException` — When $code is outside 100..599, or $reasonPhrase contains a byte other than HTAB, SP, VCHAR or obs-text (RFC 9112 reason-phrase).
**Since** 1.0.0

### `getReasonPhrase(): string` {#response-getreasonphrase}

**Returns** `string`
**Since** 1.0.0

### `getProtocolVersion(): string` {#response-getprotocolversion}

**Returns** `string`
**Since** 1.0.0

### `withProtocolVersion(string $version): static` {#response-withprotocolversion}

| Parameter | Type | Description |
|---|---|---|
| `$version` | `string` |  |

**Returns** `static`
**Since** 1.0.0

### `getHeaders(): array` {#response-getheaders}

**Returns** `array<string, string[]>`
**Since** 1.0.0

### `hasHeader(string $name): bool` {#response-hasheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `getHeader(string $name): array` {#response-getheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string[]`
**Since** 1.0.0

### `getHeaderLine(string $name): string` {#response-getheaderline}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `withHeader(string $name, mixed $value): static` {#response-withheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `string|string[]` |  |

**Returns** `static`
**Throws** `\InvalidArgumentException` — When $name is not a valid header name, or a value is not a string or contains a control character other than HTAB.
**Since** 1.0.0

### `withAddedHeader(string $name, mixed $value): static` {#response-withaddedheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `string|string[]` |  |

**Returns** `static`
**Throws** `\InvalidArgumentException` — When $name is not a valid header name, or a value is not a string or contains a control character other than HTAB.
**Since** 1.0.0

### `withoutHeader(string $name): static` {#response-withoutheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `static`
**Since** 1.0.0

### `getBody(): Psr\Http\Message\StreamInterface` {#response-getbody}

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

### `withBody(Psr\Http\Message\StreamInterface $body): static` {#response-withbody}

| Parameter | Type | Description |
|---|---|---|
| `$body` | `Psr\Http\Message\StreamInterface` |  |

**Returns** `static`
**Since** 1.0.0

