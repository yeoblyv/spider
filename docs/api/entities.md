---
id: api.entities
title: Entities
slug: /api/entities
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Entities**

# Entities

*Class* · `Spider\Markdown\Inline\Entities`

Decodes HTML5 named entities (`&amp;`) and numeric character references
(`&#65;`, `&#x41;`) per CommonMark §2.5 — both require a terminating `;`;
anything that doesn't resolve to a real entity/valid codepoint is left as
literal text (numeric references still fall back to U+FFFD, per spec).

## Methods

### `decode(string $text): string` {#entities-decode}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `string`
**Since** 1.0.0

