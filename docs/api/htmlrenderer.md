---
id: api.htmlrenderer
title: HtmlRenderer
slug: /api/htmlrenderer
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **HtmlRenderer**

# HtmlRenderer

*Class* · `Spider\Markdown\HtmlRenderer`

Walks a {@see Block} tree and renders it to HTML, calling
{@see InlineParser} once per leaf block's raw text.
Also owns Spider's one non-CommonMark extension of its own: every heading
gets a stable, de-duplicated `id` — an auto-generated kebab-case slug of
its text, or an explicit `{#anchor}` suffix — so `docs/`'s cross-page
`#anchor` links resolve in the rendered site.

## Methods

### `__construct(array $references): mixed` {#htmlrenderer-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$references` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

### `render(Spider\Markdown\Block\Block $document): string` {#htmlrenderer-render}

| Parameter | Type | Description |
|---|---|---|
| `$document` | `Spider\Markdown\Block\Block` |  |

**Returns** `string`
**Since** 1.0.0

