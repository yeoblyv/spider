---
id: api.httpexception
title: HttpException
slug: /api/httpexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **HttpException**

# HttpException

*Class* · `Spider\Http\Exception\HttpException`

## Methods

### `__construct(int $status, string $message, array $headers, int $code, ?Throwable $previous): mixed` {#httpexception-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$status` | `int` |  |
| `$message` | `string` |  |
| `$headers` | `array` |  |
| `$code` | `int` |  |
| `$previous` | `?Throwable` |  |

**Returns** `mixed`
**Since** 1.0.0

### `getStatusCode(): int` {#httpexception-getstatuscode}

**Returns** `int`
**Since** 1.0.0

### `getHeaders(): array` {#httpexception-getheaders}

**Returns** `array<string,string>`
**Since** 1.0.0

