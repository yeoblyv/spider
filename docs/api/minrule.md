---
id: api.minrule
title: MinRule
slug: /api/minrule
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MinRule**

# MinRule

*Class* · `Spider\Validation\Rule\MinRule`

Minimum string length, array count, or numeric value, depending on $value's type.
On a field declared integer or numeric (numeric mode), a numeric string is
compared by its value, so form and query input such as '1000' is bounded
like the number 1000. A non-numeric value passes in numeric mode, because
the type rule already reports it.

## Methods

### `__construct(float $min, bool $numeric): mixed` {#minrule-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$min` | `float` | The bound. |
| `$numeric` | `bool` | Compare numeric strings by value (the field is integer or numeric). |

**Returns** `mixed`
**Since** 1.0.0

### `passes(mixed $value): bool` {#minrule-passes}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `mixed` |  |

**Returns** `bool`
**Since** 1.0.0

### `message(string $field): string` {#minrule-message}

| Parameter | Type | Description |
|---|---|---|
| `$field` | `string` |  |

**Returns** `string`
**Since** 1.0.0

