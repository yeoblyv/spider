---
id: api.problemdetails
title: ProblemDetails
slug: /api/problemdetails
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ProblemDetails**

# ProblemDetails

*Class* · `Spider\Http\ProblemDetails`

An RFC 7807 `application/problem+json` error body (docs/security-and-api-spec.md §I.6).
The API pipeline's error boundary is the only place these are built —
application code raises exceptions, {@see \Spider\Http\Middleware\Api\ApiErrorMiddleware}
turns them into one of these.

## Methods

### `__construct(int $status, string $title, ?string $detail, ?string $type, ?string $instance, array $extensions): mixed` {#problemdetails-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$status` | `int` |  |
| `$title` | `string` |  |
| `$detail` | `?string` |  |
| `$type` | `?string` |  |
| `$instance` | `?string` |  |
| `$extensions` | `array` | Additional problem-specific members (e.g. "errors" for a validation failure). |

**Returns** `mixed`
**Since** 1.0.0

### `toResponse(): Psr\Http\Message\ResponseInterface` {#problemdetails-toresponse}

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

