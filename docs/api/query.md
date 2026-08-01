---
id: api.query
title: Query
slug: /api/query
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Query**

# Query

*Class* · `Spider\Database\Query`

Fluent query builder.
Values are always bound as parameters. Identifiers (table, column) are
validated against an allow-list and quoted via {@see Identifier::quote()};
the where() operator and join() type are validated against
{@see ComparisonOperator} / {@see JoinType}. No caller-supplied string
reaches SQL without validation (closes audit finding F-06).

## Methods

### `__construct(Spider\Database\DatabaseInterface $db): mixed` {#query-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `table(string $table): Spider\Database\Query` {#query-table}

| Parameter | Type | Description |
|---|---|---|
| `$table` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $table is not a valid identifier.
**Since** 1.0.0

### `select(string $fields): Spider\Database\Query` {#query-select}

Column list to select. Accepts "*" or a comma-separated list of identifiers; expressions (aliases, aggregates) are not supported yet.

| Parameter | Type | Description |
|---|---|---|
| `$fields` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When a column is not a valid identifier.
**Since** 1.0.0

### `where(string $column, mixed $operator, mixed $value): Spider\Database\Query` {#query-where}

Two call forms: where($column, $value) shorthand for equality, or where($column, $operator, $value) with an explicit operator. The forms are told apart by argument count, not by whether $value is null, so where($column, 'IS', null) is unambiguous.

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$operator` | `mixed` | The comparison operator (3-arg form) or the equality value (2-arg shorthand form). |
| `$value` | `mixed` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier, the 2-arg form's operator position is used, or $operator is not in {@see ComparisonOperator}.
**Since** 1.0.0

### `join(string $table, string $first, string $operator, string $second, Spider\Database\JoinType $type): Spider\Database\Query` {#query-join}

Join another table on an equality-shaped condition between two columns, e.g. join('profiles', 'users.id', '=', 'profiles.user_id').

| Parameter | Type | Description |
|---|---|---|
| `$table` | `string` |  |
| `$first` | `string` |  |
| `$operator` | `string` |  |
| `$second` | `string` |  |
| `$type` | `Spider\Database\JoinType` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $table/$first/$second is not a valid identifier or $operator is not in {@see ComparisonOperator}.
**Since** 1.0.0

### `leftJoin(string $table, string $first, string $operator, string $second): Spider\Database\Query` {#query-leftjoin}

| Parameter | Type | Description |
|---|---|---|
| `$table` | `string` |  |
| `$first` | `string` |  |
| `$operator` | `string` |  |
| `$second` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $table/$first/$second is not a valid identifier or $operator is not in {@see ComparisonOperator}.
**Since** 1.0.0

### `rightJoin(string $table, string $first, string $operator, string $second): Spider\Database\Query` {#query-rightjoin}

| Parameter | Type | Description |
|---|---|---|
| `$table` | `string` |  |
| `$first` | `string` |  |
| `$operator` | `string` |  |
| `$second` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $table/$first/$second is not a valid identifier or $operator is not in {@see ComparisonOperator}.
**Since** 1.0.0

### `orderBy(string $column, string $direction): Spider\Database\Query` {#query-orderby}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$direction` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier or $direction is not "ASC"/"DESC".
**Since** 1.0.0

### `limit(int $limit): Spider\Database\Query` {#query-limit}

| Parameter | Type | Description |
|---|---|---|
| `$limit` | `int` |  |

**Returns** `Spider\Database\Query`
**Since** 1.0.0

### `offset(int $offset): Spider\Database\Query` {#query-offset}

| Parameter | Type | Description |
|---|---|---|
| `$offset` | `int` |  |

**Returns** `Spider\Database\Query`
**Since** 1.0.0

### `get(): array` {#query-get}

**Returns** `array<int, array<string, mixed>>`
**Since** 1.0.0

### `first(): ?array` {#query-first}

**Returns** `array<string, mixed>|null`
**Since** 1.0.0

### `paginate(int $perPage, int $page): Spider\Database\Paginator` {#query-paginate}

A page of results plus the total row count across every page (the count query reuses this instance's where()/join() but ignores its limit/offset/order — a page is not counted against itself).

| Parameter | Type | Description |
|---|---|---|
| `$perPage` | `int` |  |
| `$page` | `int` |  |

**Returns** `Spider\Database\Paginator`
**Throws** `\InvalidArgumentException` — When $perPage or $page is less than 1.
**Since** 1.0.0

### `count(string $column): int` {#query-count}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `int`
**Throws** `\InvalidArgumentException` — When $column is not "*" or a valid identifier.
**Since** 1.0.0

### `sum(string $column): int|float` {#query-sum}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `int|float`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Since** 1.0.0

### `avg(string $column): int|float|null` {#query-avg}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `int|float|null`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Since** 1.0.0

### `min(string $column): mixed` {#query-min}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Since** 1.0.0

### `max(string $column): mixed` {#query-max}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Since** 1.0.0

### `insert(array $data): string` {#query-insert}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `array` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When a key of $data is not a valid identifier.
**Since** 1.0.0

### `update(array $data): int` {#query-update}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `array` |  |

**Returns** `int`
**Throws** `\InvalidArgumentException` — When a key of $data is not a valid identifier.
**Since** 1.0.0

### `delete(): int` {#query-delete}

**Returns** `int`
**Since** 1.0.0

