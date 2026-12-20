---
id: api.httpresponse
title: HttpResponse
slug: /api/httpresponse
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **HttpResponse**

# HttpResponse

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Filesystem\Http\HttpResponse`

A raw HTTP response — just enough for {@see \Spider\Filesystem\S3\S3Filesystem} to interpret an S3-compatible endpoint's reply.

## Methods

### `__construct(int $statusCode, array $headers, string $body): mixed` {#httpresponse-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$statusCode` | `int` |  |
| `$headers` | `array` | Lower-cased header names. |
| `$body` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

