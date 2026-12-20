---
id: api.httpclientinterface
title: HttpClientInterface
slug: /api/httpclientinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **HttpClientInterface**

# HttpClientInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Filesystem\Http\HttpClientInterface`

The minimal HTTP client {@see \Spider\Filesystem\S3\S3Filesystem} needs —
kept as its own small interface (the same call made for
{@see \Spider\Redis\RedisClientInterface} and {@see \Spider\Mail\Smtp\SmtpConnectionInterface})
rather than depending on a PSR-18 client implementation, matching this
project's "no heavy dependency for what a raw transport can do" pattern.

## Methods

### `request(string $method, string $url, array $headers, string $body): Spider\Filesystem\Http\HttpResponse` {#httpclientinterface-request}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$url` | `string` |  |
| `$headers` | `array` |  |
| `$body` | `string` |  |

**Returns** `Spider\Filesystem\Http\HttpResponse`
**Throws** `\RuntimeException` — When the request cannot be sent at all (DNS/connect failure) — a non-2xx response is not itself an error, see HttpResponse::$statusCode.
**Since** 1.0.0

