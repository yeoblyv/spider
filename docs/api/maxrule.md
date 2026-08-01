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

## Methods

### `__construct(float $max): mixed` {#maxrule-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$max` | `float` |  |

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

