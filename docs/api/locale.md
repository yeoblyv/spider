---
id: api.locale
title: Locale
slug: /api/locale
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Locale**

# Locale

*Class* · `Spider\I18n\Locale`

The active locale, its translation fallback, and the timezone user-facing dates/times display in (roadmap §5's "locale and timezone handling").

## Methods

### `__construct(string $code, string $fallbackCode, string $timezone): mixed` {#locale-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$code` | `string` |  |
| `$fallbackCode` | `string` |  |
| `$timezone` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `toDisplayTimezone(DateTimeImmutable $utc): DateTimeImmutable` {#locale-todisplaytimezone}

Converts a UTC instant (how Spider stores every timestamp — see e.g. DatabaseQueue's own docblock) to this locale's display timezone.

| Parameter | Type | Description |
|---|---|---|
| `$utc` | `DateTimeImmutable` |  |

**Returns** `DateTimeImmutable`
**Since** 1.0.0

