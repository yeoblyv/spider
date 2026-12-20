---
id: api.streamhttpclient
title: StreamHttpClient
slug: /api/streamhttpclient
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **StreamHttpClient**

# StreamHttpClient

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Filesystem\Http\StreamHttpClient`

{@see HttpClientInterface} over PHP's built-in `http`/`https` stream wrapper — no curl extension or Guzzle/PSR-18 client dependency, the same "no heavy dependency" call made for {@see \Spider\Mail\Smtp\StreamSmtpConnection}.

## Methods

### `request(string $method, string $url, array $headers, string $body): Spider\Filesystem\Http\HttpResponse` {#streamhttpclient-request}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$url` | `string` |  |
| `$headers` | `array` |  |
| `$body` | `string` |  |

**Returns** `Spider\Filesystem\Http\HttpResponse`
**Since** 1.0.0

