---
id: api.comparisonoperator
title: ComparisonOperator
slug: /api/comparisonoperator
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ComparisonOperator**

# ComparisonOperator

*Enum* · `Spider\Database\ComparisonOperator`

Closed set of SQL comparison operators that {@see Query::where()},
{@see Query::orWhere()} and {@see Query::join()} accept: an allow-list, so
an operator string can never carry arbitrary SQL.
Every operator compares with exactly one value. IN, NOT IN and null checks
have their own methods: {@see Query::whereIn()}, {@see Query::whereNotIn()},
{@see Query::whereNull()} and {@see Query::whereNotNull()}. where() also
compiles a null value with "=" to IS NULL and with "!=" to IS NOT NULL.

## Methods

### `cases(): array` {#comparisonoperator-cases}

**Returns** `array`
**Since** 1.0.0

### `from(string|int $value): static` {#comparisonoperator-from}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string|int` |  |

**Returns** `static`
**Since** 1.0.0

### `tryFrom(string|int $value): ?static` {#comparisonoperator-tryfrom}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string|int` |  |

**Returns** `?static`
**Since** 1.0.0

