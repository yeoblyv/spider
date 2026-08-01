---
id: api.pluralrules
title: PluralRules
slug: /api/pluralrules
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PluralRules**

# PluralRules

*Class* · `Spider\I18n\PluralRules`

CLDR plural-category selection (roadmap §5's "MUST provide ... pluralization"),
hand-rolled rather than pulled from a full CLDR data package (the same
"build the primitive, not the SDK" call made for Stage 6's tracing and
Stage 7's mailer/filesystem clients): only the locale families actually
verified against CLDR's plural rules are implemented below. Add a family
here (with its CLDR rule cited) before relying on a new locale's
pluralization being correct — an unlisted locale silently gets the
two-category default, which is right for most but not all languages
(e.g. Arabic's six categories are not covered).

## Methods

### `category(string $locale, int $count): string` {#pluralrules-category}

en (and this default): CLDR "one": n = 1; "other": everything else. ru, uk: CLDR "one"/"few"/"many"/"other" — both share the exact same integer thresholds (verified against CLDR's plural rules data).

| Parameter | Type | Description |
|---|---|---|
| `$locale` | `string` |  |
| `$count` | `int` |  |

**Returns** `string`
**Since** 1.0.0

