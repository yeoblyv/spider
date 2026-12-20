---
id: api.migrationlockinterface
title: MigrationLockInterface
slug: /api/migrationlockinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrationLockInterface**

# MigrationLockInterface

*Interface* · `Spider\Database\Migration\MigrationLockInterface`

Coordinates migration runs that may share a database.

## Methods

### `acquire(): void` {#migrationlockinterface-acquire}

Acquire the migration lock.

**Returns** `void`
**Throws** `MigrationException` — If the lock cannot be acquired.
**Since** 1.0.0

### `release(): void` {#migrationlockinterface-release}

Release the migration lock.

**Returns** `void`
**Throws** `MigrationException` — If releasing the lock fails.
**Since** 1.0.0

