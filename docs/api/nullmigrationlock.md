---
id: api.nullmigrationlock
title: NullMigrationLock
slug: /api/nullmigrationlock
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **NullMigrationLock**

# NullMigrationLock

*Class* · `Spider\Database\Migration\NullMigrationLock`

No-op migration lock for databases without advisory locking support.

## Methods

### `acquire(): void` {#nullmigrationlock-acquire}

Acquire the no-op lock.

**Returns** `void`
**Since** 1.0.0

### `release(): void` {#nullmigrationlock-release}

Release the no-op lock.

**Returns** `void`
**Since** 1.0.0

