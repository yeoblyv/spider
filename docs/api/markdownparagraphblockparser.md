---
id: api.markdownparagraphblockparser
title: MarkdownParagraphBlockParser
slug: /api/markdownparagraphblockparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownParagraphBlockParser**

# MarkdownParagraphBlockParser

*Class* · `Spider\Markdown\MarkdownParagraphBlockParser`

## Methods

### `__construct(Spider\Markdown\MarkdownInlineParser $inline): mixed` {#markdownparagraphblockparser-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$inline` | `Spider\Markdown\MarkdownInlineParser` |  |

**Returns** `mixed`
**Since** 1.0.0

### `match(string $line): bool` {#markdownparagraphblockparser-match}

| Parameter | Type | Description |
|---|---|---|
| `$line` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `parse(array $lines, int $startLine): array` {#markdownparagraphblockparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$lines` | `array` |  |
| `$startLine` | `int` |  |

**Returns** `array{0: string|null, 1: int}`
**Since** 1.0.0

