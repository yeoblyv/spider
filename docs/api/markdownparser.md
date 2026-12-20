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
test suite (see `tests/Unit/Markdown/CommonMarkSpecTest.php`), with two
intentional, documented deviations:
- raw HTML (blocks and inline tags) is rendered escaped rather than passed
through;
- block quotes and list items nest at most $maxNestingDepth levels deep;
a deeper marker stays in the text as paragraph content.
GFM tables and strikethrough are supported as extensions.
Safe to use on untrusted input within its limits: input longer than
$maxInputBytes is rejected with {@see MarkdownLimitException} before any
parsing, and parsing time grows linearly with the input. At the default
limits, the adversarial inputs in
`tests/Security/MarkdownDenialOfServiceTest.php` each parse in well under a
second and peak below 100 MB of memory, so they fit `memory_limit=128M`.
Invalid UTF-8 sequences are replaced with U+FFFD before parsing.

## Methods

### `__construct(int $maxInputBytes, int $maxNestingDepth): mixed` {#markdownparser-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$maxInputBytes` | `int` | Largest input, in bytes, that parse() accepts. |
| `$maxNestingDepth` | `int` | How many block quotes and list items may enclose one another. |

**Returns** `mixed`
**Since** 1.0.0 The $maxInputBytes and $maxNestingDepth options.

### `parse(string $markdown): string` {#markdownparser-parse}

| Parameter | Type | Description |
|---|---|---|
| `$markdown` | `string` |  |

**Returns** `string`
**Throws** `MarkdownLimitException` — When $markdown is longer than $maxInputBytes.
**Since** 1.0.0

