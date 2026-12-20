---
id: api.clientip
title: ClientIp
slug: /api/clientip
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ClientIp**

# ClientIp

*Class* · `Spider\Http\ClientIp`

The address of the client a request came from: the request attribute
{@see self::ATTRIBUTE}, which ServerRequestFactory resolves through
{@see TrustedProxies}, or the direct peer (REMOTE_ADDR) when the
attribute is not set. Use it for rate limiting and login throttling.

## Methods

### `of(Psr\Http\Message\ServerRequestInterface $request): string` {#clientip-of}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `string`
**Since** 1.0.0

