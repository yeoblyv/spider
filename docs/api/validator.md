---
id: api.validator
title: Validator
slug: /api/validator
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Validator**

# Validator

*Class* · `Spider\Validation\Validator`

Rule tokens are pipe-delimited (e.g. "required|string|max:255"). "required"
and "nullable" are control-flow, not delegated to a Rule: a missing or
empty value fails immediately under "required" and every other rule for
that field is skipped (checking a type/format rule against absent data is
meaningless); without "required" a missing value is simply omitted from
the result, valid or not.

## Methods

### `validate(array $input, array $schema): array` {#validator-validate}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `array` |  |
| `$schema` | `array` |  |

**Returns** `array`
**Since** 1.0.0

