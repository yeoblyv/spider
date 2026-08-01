---
id: api.markdowninlineparser
title: MarkdownInlineParser
slug: /api/markdowninlineparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownInlineParser**

# MarkdownInlineParser

*Class* · `Spider\Markdown\MarkdownInlineParser`

Renders inline Markdown to HTML.
Input is HTML-escaped up front, so the output is XSS-safe by default; link
and image URLs are additionally passed through a scheme allow-list.

## Methods

### `parse(string $text): string` {#markdowninlineparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `string`
**Since** 1.0.0

