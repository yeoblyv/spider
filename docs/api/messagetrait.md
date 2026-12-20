---
id: api.messagetrait
title: MessageTrait
slug: /api/messagetrait
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MessageTrait**

# MessageTrait

*Trait* · `Spider\Http\Message\MessageTrait`

Shared PSR-7 MessageInterface implementation (protocol version, headers,
body), used by both {@see Response} and {@see ServerRequest}.
Header names and values are validated on every write: a header that could
carry a CR/LF is a request/response-splitting primitive, not a formatting
detail (the header-injection control from docs/security-and-api-spec.md).
Names must be RFC 9110 tokens; values may hold only HTAB, SP, visible ASCII
and obs-text bytes, and lose leading and trailing SP and HTAB.

## Methods

### `getProtocolVersion(): string` {#messagetrait-getprotocolversion}

**Returns** `string`
**Since** 1.0.0

### `withProtocolVersion(string $version): static` {#messagetrait-withprotocolversion}

| Parameter | Type | Description |
|---|---|---|
| `$version` | `string` |  |

**Returns** `static`
**Since** 1.0.0

### `getHeaders(): array` {#messagetrait-getheaders}

**Returns** `array<string, string[]>`
**Since** 1.0.0

### `hasHeader(string $name): bool` {#messagetrait-hasheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `getHeader(string $name): array` {#messagetrait-getheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string[]`
**Since** 1.0.0

### `getHeaderLine(string $name): string` {#messagetrait-getheaderline}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `withHeader(string $name, mixed $value): static` {#messagetrait-withheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `string|string[]` |  |

**Returns** `static`
**Throws** `\InvalidArgumentException` — When $name is not a valid header name, or a value is not a string or contains a control character other than HTAB.
**Since** 1.0.0

### `withAddedHeader(string $name, mixed $value): static` {#messagetrait-withaddedheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$value` | `string|string[]` |  |

**Returns** `static`
**Throws** `\InvalidArgumentException` — When $name is not a valid header name, or a value is not a string or contains a control character other than HTAB.
**Since** 1.0.0

### `withoutHeader(string $name): static` {#messagetrait-withoutheader}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `static`
**Since** 1.0.0

### `getBody(): Psr\Http\Message\StreamInterface` {#messagetrait-getbody}

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

### `withBody(Psr\Http\Message\StreamInterface $body): static` {#messagetrait-withbody}

| Parameter | Type | Description |
|---|---|---|
| `$body` | `Psr\Http\Message\StreamInterface` |  |

**Returns** `static`
**Since** 1.0.0

