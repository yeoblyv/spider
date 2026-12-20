---
id: api.markdownparserinterface
title: MarkdownParserInterface
slug: /api/markdownparserinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownParserInterface**

# MarkdownParserInterface

*Interface* · `Spider\Markdown\MarkdownParserInterface`

## Methods

### `parse(string $markdown): string` {#markdownparserinterface-parse}

Convert Markdown source into HTML.

| Parameter | Type | Description |
|---|---|---|
| `$markdown` | `string` |  |

**Returns** `string`
**Throws** `MarkdownLimitException` — When the input exceeds the parser's size limit.
**Since** 1.0.0

