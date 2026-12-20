---
id: api.utf8
title: Utf8
slug: /api/utf8
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Utf8**

# Utf8

*Class* · `Spider\Markdown\Utf8`

UTF-8 handling shared by the Markdown parsers.

## Methods

### `prepare(string $text): string` {#utf8-prepare}

Returns $text with every invalid UTF-8 sequence replaced by U+FFFD, as cmark does, and records with PHP that the result is valid UTF-8. The second part matters for speed: a /u regex matched at an offset other than 0 re-validates the whole subject on every call unless PHP already knows the string is valid, which one successful match from offset 0 records. Without it, scanning a long text with anchored /u matches is quadratic.

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `string`
**Since** 1.0.0

