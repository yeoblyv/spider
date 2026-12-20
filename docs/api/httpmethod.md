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

*Class* · `Spider\Http\HttpMethod`

HTTP methods as bit flags for route definitions; combine them with `|`.
A route that allows GET also serves HEAD: the router falls back to it and
the response keeps the GET status and headers without the body. A plain
OPTIONS request on a routed path is answered with 204 and an Allow header.
Register HEAD or OPTIONS only for a route that handles them itself.

## Methods

### `fromName(string $method): int` {#httpmethod-fromname}

The flag for an upper-case method name, or 0 for a method without one.

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `names(int $methods): array` {#httpmethod-names}

The names of the methods whose flags are set, in the order the flags are declared.

| Parameter | Type | Description |
|---|---|---|
| `$methods` | `int` |  |

**Returns** `list<string>`
**Since** 1.0.0

