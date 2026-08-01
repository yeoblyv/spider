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

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Spider\Database\Migration\MigrationRegistry $registry): mixed` {#migrationrunner-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$registry` | `Spider\Database\Migration\MigrationRegistry` |  |

**Returns** `mixed`
**Since** 1.0.0

### `up(): void` {#migrationrunner-up}

Apply every pending migration, in version order, one transaction per migration.

**Returns** `void`
**Since** 1.0.0

### `down(): void` {#migrationrunner-down}

Roll back only the most recently applied migration.

**Returns** `void`
**Since** 1.0.0

### `status(): array` {#migrationrunner-status}

**Returns** `array<string, MigrationStatus>` — Every discovered migration's version mapped to its status.
**Since** 1.0.0

