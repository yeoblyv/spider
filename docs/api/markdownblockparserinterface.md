---
id: api.markdownblockparserinterface
title: MarkdownBlockParserInterface
slug: /api/markdownblockparserinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownBlockParserInterface**

# MarkdownBlockParserInterface

*Interface* · `Spider\Markdown\MarkdownBlockParserInterface`

## Methods

### `match(string $line): bool` {#markdownblockparserinterface-match}

Whether this parser can handle the block starting at the given line.

| Parameter | Type | Description |
|---|---|---|
| `$line` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `parse(array $lines, int $startLine): array` {#markdownblockparserinterface-parse}

Parse the block.

| Parameter | Type | Description |
|---|---|---|
| `$lines` | `array` |  |
| `$startLine` | `int` |  |

**Returns** `array{0: string|null, 1: int}` — [html, linesConsumed]
**Since** 1.0.0

