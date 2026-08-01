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

## Methods

### `__construct(float $min): mixed` {#minrule-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$min` | `float` |  |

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

