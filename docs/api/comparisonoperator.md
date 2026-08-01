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

Closed set of SQL comparison operators {@see Query::where()} accepts — an
allow-list so an operator string can never smuggle arbitrary SQL (closes
audit finding F-06).
Limited to operators that take exactly one bound value; `IN`/`NOT IN`
(multiple values) and `IS [NOT] NULL` (no value) need a shape `where()`
does not support yet and are left for the query builder extension work in
docs/roadmap.md §2.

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

