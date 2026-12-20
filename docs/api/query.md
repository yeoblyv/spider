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
A Query without a table is an entry point: it holds only the connection,
and every clause and terminal method refuses to run on it. table() returns
a new Query for one statement and leaves the entry point unchanged, so
conditions, joins and limits never carry over from one statement to the
next and an entry point is safe to share, for example as a container
service. Clause methods modify and return the query they are called on;
clone it to build two statements from a common start.
Values are always bound as parameters. Identifiers (table, column) are
validated against an allow-list and quoted via {@see Identifier::quote()};
comparison operators and join types are validated against
{@see ComparisonOperator} / {@see JoinType}. No caller-supplied string
reaches SQL without validation.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db): mixed` {#query-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `table(string $table): Spider\Database\Query` {#query-table}

Start a new statement on $table. Returns a new Query on the same connection with only the table set. This instance is left unchanged, and nothing set on it carries over.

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
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `where(string $column, mixed $operator, mixed $value): Spider\Database\Query` {#query-where}

Add a comparison, combined with the previous conditions by AND. Two call forms, told apart by argument count rather than by whether $value is null: where($column, $value) compares for equality, and where($column, $operator, $value) uses an operator from {@see ComparisonOperator}. A null value compiles to IS NULL in the two-argument form and with "=", and to IS NOT NULL with "!="; any other operator with null is rejected, because SQL never evaluates such a comparison to true.

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$operator` | `mixed` | The comparison operator (three-argument form) or the value to compare with (two-argument form). |
| `$value` | `mixed` | The value to compare with (three-argument form). |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier, $operator is not in {@see ComparisonOperator}, or $value is null with an operator other than "=" or "!=".
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `orWhere(string $column, mixed $operator, mixed $value): Spider\Database\Query` {#query-orwhere}

Add a comparison, combined with the previous conditions by OR. Takes the same call forms and null rules as {@see where()}. AND binds tighter than OR, so where('a', 1)->where('b', 2)->orWhere('c', 3) matches (a AND b) OR c; use {@see whereGroup()} to group differently.

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$operator` | `mixed` | The comparison operator (three-argument form) or the value to compare with (two-argument form). |
| `$value` | `mixed` | The value to compare with (three-argument form). |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier, $operator is not in {@see ComparisonOperator}, or $value is null with an operator other than "=" or "!=".
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `whereNull(string $column): Spider\Database\Query` {#query-wherenull}

Match rows where $column is NULL, combined with the previous conditions by AND.

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `whereNotNull(string $column): Spider\Database\Query` {#query-wherenotnull}

Match rows where $column is not NULL, combined with the previous conditions by AND.

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `whereIn(string $column, array $values): Spider\Database\Query` {#query-wherein}

Match rows where $column equals one of $values, combined with the previous conditions by AND. Each value is a bound parameter. An empty list matches no row. Null is rejected because IN never matches it; use {@see whereNull()}. The list is not split into batches, so together with the other bound values it must fit the driver's placeholder limit for one statement (65535 on MySQL).

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$values` | `array` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier or $values contains null.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `whereNotIn(string $column, array $values): Spider\Database\Query` {#query-wherenotin}

Match rows where $column equals none of $values, combined with the previous conditions by AND. Each value is a bound parameter. An empty list excludes nothing, so every row passes this condition. Null is rejected because a null in NOT IN makes the condition fail for every row; use {@see whereNotNull()}. Like a comparison, NOT IN does not match rows whose $column is NULL. The list is not split into batches, so together with the other bound values it must fit the driver's placeholder limit for one statement (65535 on MySQL).

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$values` | `array` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier or $values contains null.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `whereGroup(callable $callback): Spider\Database\Query` {#query-wheregroup}

Add the conditions $callback builds as one parenthesized group, combined with the previous conditions by AND. $callback receives a new Query on the same table and adds conditions to it; its return value is ignored. A group without conditions adds nothing.

| Parameter | Type | Description |
|---|---|---|
| `$callback` | `callable` |  |

**Returns** `Spider\Database\Query`
**Throws** `\LogicException` — When no table is set, or $callback sets anything other than conditions on the group.
**Since** 1.0.0

### `orWhereGroup(callable $callback): Spider\Database\Query` {#query-orwheregroup}

Add the conditions $callback builds as one parenthesized group, combined with the previous conditions by OR. Works like {@see whereGroup()}.

| Parameter | Type | Description |
|---|---|---|
| `$callback` | `callable` |  |

**Returns** `Spider\Database\Query`
**Throws** `\LogicException` — When no table is set, or $callback sets anything other than conditions on the group.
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
**Throws** `\LogicException` — When no table is set.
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
**Throws** `\LogicException` — When no table is set.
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
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `orderBy(string $column, string $direction): Spider\Database\Query` {#query-orderby}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |
| `$direction` | `string` |  |

**Returns** `Spider\Database\Query`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier or $direction is not "ASC"/"DESC".
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `limit(int $limit): Spider\Database\Query` {#query-limit}

| Parameter | Type | Description |
|---|---|---|
| `$limit` | `int` |  |

**Returns** `Spider\Database\Query`
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `offset(int $offset): Spider\Database\Query` {#query-offset}

| Parameter | Type | Description |
|---|---|---|
| `$offset` | `int` |  |

**Returns** `Spider\Database\Query`
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `get(): array` {#query-get}

**Returns** `array<int, array<string, mixed>>`
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `first(): ?array` {#query-first}

**Returns** `array<string, mixed>|null`
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `paginate(int $perPage, int $page): Spider\Database\Paginator` {#query-paginate}

A page of results plus the total row count across every page. The count query reuses this query's conditions and joins but ignores its limit, offset and order, because a page is not counted against itself.

| Parameter | Type | Description |
|---|---|---|
| `$perPage` | `int` |  |
| `$page` | `int` |  |

**Returns** `Spider\Database\Paginator`
**Throws** `\InvalidArgumentException` — When $perPage or $page is less than 1.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `count(string $column): int` {#query-count}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `int`
**Throws** `\InvalidArgumentException` — When $column is not "*" or a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `sum(string $column): int|float` {#query-sum}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `int|float`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `avg(string $column): int|float|null` {#query-avg}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `int|float|null`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `min(string $column): mixed` {#query-min}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `max(string $column): mixed` {#query-max}

| Parameter | Type | Description |
|---|---|---|
| `$column` | `string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $column is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `insert(array $data): string` {#query-insert}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `array` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When a key of $data is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `update(array $data): int` {#query-update}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `array` |  |

**Returns** `int`
**Throws** `\InvalidArgumentException` — When a key of $data is not a valid identifier.
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

### `delete(): int` {#query-delete}

**Returns** `int`
**Throws** `\LogicException` — When no table is set.
**Since** 1.0.0

