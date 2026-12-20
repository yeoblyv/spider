---
id: api.migrationrunner
title: MigrationRunner
slug: /api/migrationrunner
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrationRunner**

# MigrationRunner

*Class* · `Spider\Database\Migration\MigrationRunner`

Applies and rolls back migrations, tracking applied versions in a
`migrations` table so a re-run only touches pending ones.
Migrations are not transactional. MySQL DDL commits implicitly, so a failed
migration stays Pending and statements before the failure may already be
committed. A migration that needs atomic data changes must open its own
transaction. The runner is intended for CLI processes and serializes runs
with its configured migration lock.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Spider\Database\Migration\MigrationRegistry $registry, ?Spider\Database\Migration\MigrationLockInterface $lock): mixed` {#migrationrunner-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$registry` | `Spider\Database\Migration\MigrationRegistry` |  |
| `$lock` | `?Spider\Database\Migration\MigrationLockInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `up(): array` {#migrationrunner-up}

Apply every pending migration in version order.

**Returns** `list<string>` — Versions applied by this call.
**Throws** `MigrationException` — If a migration fails or the lock is unavailable.
**Since** 1.0.0

### `down(int $steps): array` {#migrationrunner-down}

Roll back the most recently applied migrations.

| Parameter | Type | Description |
|---|---|---|
| `$steps` | `int` | Number of migrations to roll back. |

**Returns** `list<string>` — Versions rolled back by this call.
**Throws** `MigrationException` — If a migration fails or the lock is unavailable.
**Throws** `\InvalidArgumentException` — If $steps is less than one.
**Since** 1.0.0

### `status(): array` {#migrationrunner-status}

Report the status of every discovered migration.

**Returns** `array<string, MigrationStatus>` — Every discovered migration's version mapped to its status.
**Throws** `MigrationException` — If the lock is unavailable.
**Since** 1.0.0

