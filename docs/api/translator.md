---
id: api.translator
title: Translator
slug: /api/translator
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Translator**

# Translator

*Class* · `Spider\I18n\Translator`

## Methods

### `__construct(Spider\I18n\MessageLoaderInterface $loader, Spider\I18n\PluralRules $pluralRules, Spider\I18n\Locale $locale): mixed` {#translator-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$loader` | `Spider\I18n\MessageLoaderInterface` |  |
| `$pluralRules` | `Spider\I18n\PluralRules` |  |
| `$locale` | `Spider\I18n\Locale` |  |

**Returns** `mixed`
**Since** 1.0.0

### `trans(string $key, array $replace, ?string $locale): string` {#translator-trans}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$replace` | `array` |  |
| `$locale` | `?string` |  |

**Returns** `string`
**Since** 1.0.0

### `choice(string $key, int $count, array $replace, ?string $locale): string` {#translator-choice}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$count` | `int` |  |
| `$replace` | `array` |  |
| `$locale` | `?string` |  |

**Returns** `string`
**Since** 1.0.0

