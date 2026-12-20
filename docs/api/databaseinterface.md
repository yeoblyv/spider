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

### `inTransaction(): bool` {#databaseinterface-intransaction}

Whether the driver currently has an open transaction. MySQL ends a transaction implicitly for DDL, so this may become false while a transaction callback is still running.

**Returns** `bool`
**Since** 1.0.0

### `transaction(callable $callback): mixed` {#databaseinterface-transaction}

Run $callback inside a transaction: committed if it returns normally, rolled back (and the exception re-thrown) if it throws. A call nested inside another transaction() joins the outer transaction rather than starting a new one. A statement that commits implicitly, such as MySQL DDL, ends the transaction early and later statements in the callback run in autocommit mode.

| Parameter | Type | Description |
|---|---|---|
| `$callback` | `callable` |  |

**Returns** `T`
**Since** 1.0.0

