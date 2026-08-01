---
id: api.markdownlistblockparser
title: MarkdownListBlockParser
slug: /api/markdownlistblockparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MarkdownListBlockParser**

# MarkdownListBlockParser

*Class* · `Spider\Markdown\MarkdownListBlockParser`

## Methods

### `__construct(Spider\Markdown\MarkdownInlineParser $inline): mixed` {#markdownlistblockparser-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$inline` | `Spider\Markdown\MarkdownInlineParser` |  |

**Returns** `mixed`
**Since** 1.0.0

### `match(string $line): bool` {#markdownlistblockparser-match}

| Parameter | Type | Description |
|---|---|---|
| `$line` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `parse(array $lines, int $startLine): array` {#markdownlistblockparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$lines` | `array` |  |
| `$startLine` | `int` |  |

**Returns** `array{0: string|null, 1: int}`
**Since** 1.0.0

