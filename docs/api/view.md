---
id: api.view
title: View
slug: /api/view
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **View**

# View

*Class* · `Spider\Mvc\View`

Renders PHP templates with HTML-escaped data.
Every value passed to render() reaches the template already escaped for
HTML text and quoted attributes: strings and Stringable values through
htmlspecialchars(), arrays recursively (string keys included). Integers,
floats, booleans, null, DateTimeInterface and BackedEnum values pass
unchanged; any other object is rejected, because its properties would
bypass escaping. Templates print trusted markup with `$raw('name')`, which
returns the original value of a top-level variable, and escape values they
compute themselves with `$e()`.
Templates run in an isolated scope: they see their data and the helpers
(`$e`, `$raw`, `$csrf_field`, `$nonce`), never `$this` or the View. A
template that throws leaves no partial output and no open output buffer.

## Methods

### `__construct(string $baseDir, Spider\Security\Csp\Nonce $nonce, ?Spider\Security\Csrf\CsrfTokenManager $csrf): mixed` {#view-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$baseDir` | `string` |  |
| `$nonce` | `Spider\Security\Csp\Nonce` |  |
| `$csrf` | `?Spider\Security\Csrf\CsrfTokenManager` | Backs `$csrf_field()`; without it that helper throws. |

**Returns** `mixed`
**Since** 1.0.0

### `render(string $template, array $data): string` {#view-render}

| Parameter | Type | Description |
|---|---|---|
| `$template` | `string` |  |
| `$data` | `array` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When a key is reserved or a value cannot be escaped.
**Throws** `\RuntimeException` — When the template does not exist.
**Since** 1.0.0

