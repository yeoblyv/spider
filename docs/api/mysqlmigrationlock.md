---
id: api.mysqlmigrationlock
title: MySqlMigrationLock
slug: /api/mysqlmigrationlock
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MySqlMigrationLock**

# MySqlMigrationLock

*Class* · `Spider\Database\Migration\MySqlMigrationLock`

Session-scoped MySQL advisory lock for the migration runner.
The lock is held by the database session and released explicitly or when
the session terminates. The runner is intended for CLI processes, where a
failed process therefore releases the lock with its connection.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, int $timeoutSeconds): mixed` {#mysqlmigrationlock-__construct}

Create a MySQL migration lock.

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$timeoutSeconds` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `acquire(): void` {#mysqlmigrationlock-acquire}

Acquire the database-wide migration lock for this schema.

**Returns** `void`
**Throws** `MigrationException` — If the lock is held or unavailable.
**Since** 1.0.0

### `release(): void` {#mysqlmigrationlock-release}

Release the database-wide migration lock for this schema.

**Returns** `void`
**Throws** `MigrationException` — If the database cannot release the lock.
**Since** 1.0.0

