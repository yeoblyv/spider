---
id: api.trustedupstream
title: TrustedUpstream
slug: /api/trustedupstream
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TrustedUpstream**

# TrustedUpstream

*Class* · `Spider\Http\TrustedUpstream`

Whether a request reached the application through a proxy listed in
TRUSTED_PROXIES: the request attribute {@see self::ATTRIBUTE}, which
ServerRequestFactory sets. Headers that only an upstream should set,
such as X-Request-Id and traceparent, are honoured only then; a request
built any other way counts as untrusted.

## Methods

### `of(Psr\Http\Message\ServerRequestInterface $request): bool` {#trustedupstream-of}

| Parameter | Type | Description |
|---|---|---|
| `$request` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `bool`
**Since** 1.0.0

