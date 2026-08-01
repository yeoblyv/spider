---
id: api.databaseinterface
title: DatabaseInterface
slug: /api/databaseinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DatabaseInterface**

# DatabaseInterface

*Interface* · `Spider\Database\DatabaseInterface`

## Methods

### `query(string $sql, array $params): PDOStatement` {#databaseinterface-query}

| Parameter | Type | Description |
|---|---|---|
| `$sql` | `string` |  |
| `$params` | `array` |  |

**Returns** `PDOStatement`
**Since** 1.0.0

### `lastInsertId(): string` {#databaseinterface-lastinsertid}

**Returns** `string`
**Since** 1.0.0

### `beginTransaction(): bool` {#databaseinterface-begintransaction}

**Returns** `bool`
**Since** 1.0.0

### `commit(): bool` {#databaseinterface-commit}

**Returns** `bool`
**Since** 1.0.0

### `rollBack(): bool` {#databaseinterface-rollback}

**Returns** `bool`
**Since** 1.0.0

### `transaction(callable $callback): mixed` {#databaseinterface-transaction}

Run $callback inside a transaction: committed if it returns normally, rolled back (and the exception re-thrown) if it throws. A call nested inside another transaction() joins the outer transaction rather than starting a new one.

| Parameter | Type | Description |
|---|---|---|
| `$callback` | `callable` |  |

**Returns** `T`
**Since** 1.0.0

