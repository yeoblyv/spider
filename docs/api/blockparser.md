---
id: api.blockparser
title: BlockParser
slug: /api/blockparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **BlockParser**

# BlockParser

*Class* · `Spider\Markdown\Block\BlockParser`

Builds a block-structure tree from Markdown source, following the two-phase
strategy CommonMark's own spec describes (Appendix: "A parsing strategy"):
for every line, first match as far as possible into the currently open
containers, then open any new containers/leaf the remainder of the line
starts, then either continue or close the open leaf block.
Inline content (emphasis, links, code spans, …) is deliberately left
unparsed here — each leaf block keeps its raw text in {@see Block::$lines}
for {@see \Spider\Markdown\Inline\InlineParser} to process once the block
structure (and therefore link reference definitions) is fully known.

## Methods

### `parse(string $markdown): Spider\Markdown\Block\Block` {#blockparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$markdown` | `string` |  |

**Returns** `Spider\Markdown\Block\Block`
**Since** 1.0.0

### `references(): array` {#blockparser-references}

**Returns** `array<string, array{dest: string, title: ?string}>`
**Since** 1.0.0

