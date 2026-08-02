---
id: api.markdownparser
title: MarkdownParser
slug: /api/markdownparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownParser**

# MarkdownParser

*Class* · `Spider\Markdown\MarkdownParser`

Converts Markdown source to HTML: {@see BlockParser} builds the block
structure (also collecting link reference definitions), then
{@see HtmlRenderer} walks it, parsing each leaf block's inline content.
Targets the CommonMark 0.31.2 spec, verified against its own ~650-example
test suite (see `tests/Markdown/CommonMarkSpecTest.php`) — with one
intentional, documented deviation: raw HTML (blocks and inline tags) is
rendered escaped rather than passed through, so this parser stays safe to
use on untrusted input. GFM tables are supported as an extension.

## Methods

### `__construct(): mixed` {#markdownparser-__construct}

**Returns** `mixed`
**Since** 1.0.0

### `parse(string $markdown): string` {#markdownparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$markdown` | `string` |  |

**Returns** `string`
**Since** 1.0.0

