---
id: api.maxrule
title: MaxRule
slug: /api/maxrule
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MaxRule**

# MaxRule

*Class* · `Spider\Validation\Rule\MaxRule`

Maximum string length, array count, or numeric value, depending on $value's type.
On a field declared integer or numeric (numeric mode), a numeric string is
compared by its value, so form and query input such as '1000' is bounded
like the number 1000. A non-numeric value passes in numeric mode, because
the type rule already reports it.

## Methods

### `__construct(float $max, bool $numeric): mixed` {#maxrule-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$max` | `float` | The bound. |
| `$numeric` | `bool` | Compare numeric strings by value (the field is integer or numeric). |

**Returns** `mixed`
**Since** 1.0.0

### `passes(mixed $value): bool` {#maxrule-passes}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `mixed` |  |

**Returns** `bool`
**Since** 1.0.0

### `message(string $field): string` {#maxrule-message}

| Parameter | Type | Description |
|---|---|---|
| `$field` | `string` |  |

**Returns** `string`
**Since** 1.0.0

