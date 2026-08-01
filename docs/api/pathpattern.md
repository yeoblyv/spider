---
id: api.pathpattern
title: PathPattern
slug: /api/pathpattern
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PathPattern**

# PathPattern

*Class* · `Spider\Util\PathPattern`

Simple glob path matching, e.g. "/admin/*", "/assets/**", "/login".
- `*`  matches a single path segment
- `**` matches any number of segments

## Methods

### `any(array $patterns, string $path): bool` {#pathpattern-any}

| Parameter | Type | Description |
|---|---|---|
| `$patterns` | `array` |  |
| `$path` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `match(string $pattern, string $path): bool` {#pathpattern-match}

| Parameter | Type | Description |
|---|---|---|
| `$pattern` | `string` |  |
| `$path` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

