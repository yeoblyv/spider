---
id: api.responseemitter
title: ResponseEmitter
slug: /api/responseemitter
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ResponseEmitter**

# ResponseEmitter

*Class* · `Spider\Http\ResponseEmitter`

Emits a PSR-7 response to the PHP SAPI: status line, headers, then body.
PSR-7 itself defines no such method — a response is a value object, not
something that knows how to output itself — so this is the one place
framework code calls header()/http_response_code()/echo.

## Methods

### `emit(Psr\Http\Message\ResponseInterface $response): void` {#responseemitter-emit}

| Parameter | Type | Description |
|---|---|---|
| `$response` | `Psr\Http\Message\ResponseInterface` |  |

**Returns** `void`
**Since** 1.0.0

