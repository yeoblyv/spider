---
id: api.httpmethod
title: HttpMethod
slug: /api/httpmethod
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **HttpMethod**

# HttpMethod

*Enum* · `Spider\Http\HttpMethod`

HTTP methods supported by the routing API.

## Methods

### `fromRequestMethod(string $method): ?Spider\Http\HttpMethod` {#httpmethod-fromrequestmethod}

Return a supported method from a request, or null for an unknown method.

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |

**Returns** `?Spider\Http\HttpMethod`
**Since** 1.0.0

### `cases(): array` {#httpmethod-cases}

**Returns** `array`
**Since** 1.0.0

### `from(string|int $value): static` {#httpmethod-from}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string|int` |  |

**Returns** `static`
**Since** 1.0.0

### `tryFrom(string|int $value): ?static` {#httpmethod-tryfrom}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string|int` |  |

**Returns** `?static`
**Since** 1.0.0

