---
id: api.block
title: Block
slug: /api/block
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Block**

# Block

*Class* · `Spider\Markdown\Block\Block`

A node in the block-structure tree built by {@see BlockParser}.
One class covers every block type (container and leaf) rather than a
subclass per type, mirroring cmark's own single tagged-struct node — the
fields below are simply left unused for types that don't need them.

## Methods

### `__construct(Spider\Markdown\Block\BlockType $type): mixed` {#block-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$type` | `Spider\Markdown\Block\BlockType` |  |

**Returns** `mixed`
**Since** 1.0.0

### `appendChild(Spider\Markdown\Block\Block $child): void` {#block-appendchild}

| Parameter | Type | Description |
|---|---|---|
| `$child` | `Spider\Markdown\Block\Block` |  |

**Returns** `void`
**Since** 1.0.0

### `lastChild(): ?Spider\Markdown\Block\Block` {#block-lastchild}

**Returns** `?Spider\Markdown\Block\Block`
**Since** 1.0.0

