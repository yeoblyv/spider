---
id: api.markdownblockquoteblockparser
title: MarkdownBlockquoteBlockParser
slug: /api/markdownblockquoteblockparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownBlockquoteBlockParser**

# MarkdownBlockquoteBlockParser

*Class* · `Spider\Markdown\MarkdownBlockquoteBlockParser`

## Methods

### `__construct(Spider\Markdown\MarkdownInlineParser $inline): mixed` {#markdownblockquoteblockparser-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$inline` | `Spider\Markdown\MarkdownInlineParser` |  |

**Returns** `mixed`
**Since** 1.0.0

### `match(string $line): bool` {#markdownblockquoteblockparser-match}

| Parameter | Type | Description |
|---|---|---|
| `$line` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `parse(array $lines, int $startLine): array` {#markdownblockquoteblockparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$lines` | `array` |  |
| `$startLine` | `int` |  |

**Returns** `array{0: string|null, 1: int}`
**Since** 1.0.0

