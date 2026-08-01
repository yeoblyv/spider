---
id: api.messageloaderinterface
title: MessageLoaderInterface
slug: /api/messageloaderinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MessageLoaderInterface**

# MessageLoaderInterface

*Interface* · `Spider\I18n\MessageLoaderInterface`

## Methods

### `load(string $locale, string $group): array` {#messageloaderinterface-load}

The message tree for $locale's $group (e.g. "messages" for a `messages.php` file), possibly nested for dot-path keys like "validation.custom.email.required". Returns [] when nothing is defined for this locale/group — a missing translation, not an error.

| Parameter | Type | Description |
|---|---|---|
| `$locale` | `string` |  |
| `$group` | `string` |  |

**Returns** `array<string, mixed>`
**Since** 1.0.0

