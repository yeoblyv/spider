---
id: api.inlineparser
title: InlineParser
slug: /api/inlineparser
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **InlineParser**

# InlineParser

*Class* · `Spider\Markdown\Inline\InlineParser`

Converts one leaf block's raw text into inline HTML, following CommonMark
§6: a single left-to-right scan builds a doubly-linked list of text/
delimiter nodes (resolving code spans, autolinks, and links/images as
brackets close), then the delimiter stack is walked once more to pair
emphasis/strong-emphasis runs (spec Appendix "A parsing strategy").
Raw HTML — both inline tags and the spec's autolink-adjacent constructs —
is recognized structurally but rendered escaped, not passed through: an
intentional, documented deviation from strict CommonMark output so this
parser stays safe to use on untrusted input. See `docs/architecture/` for
the rationale.

## Methods

### `__construct(array $references): mixed` {#inlineparser-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$references` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

### `parse(string $text): string` {#inlineparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `string`
**Since** 1.0.0

