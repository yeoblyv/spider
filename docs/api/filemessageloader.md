---
id: api.filemessageloader
title: FileMessageLoader
slug: /api/filemessageloader
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **FileMessageLoader**

# FileMessageLoader

*Class* · `Spider\I18n\FileMessageLoader`

Loads message trees from `{$baseDir}/{$locale}/{$group}.php` files, each
expected to `return` a (possibly nested) associative array — the same
"PHP file returning a value" convention as Spider's own config/route/
migration files.

## Methods

### `__construct(string $baseDir): mixed` {#filemessageloader-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$baseDir` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `load(string $locale, string $group): array` {#filemessageloader-load}

| Parameter | Type | Description |
|---|---|---|
| `$locale` | `string` |  |
| `$group` | `string` |  |

**Returns** `array`
**Since** 1.0.0

