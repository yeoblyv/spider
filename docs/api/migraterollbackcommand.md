---
id: api.migraterollbackcommand
title: MigrateRollbackCommand
slug: /api/migraterollbackcommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrateRollbackCommand**

# MigrateRollbackCommand

*Class* · `Spider\Console\Command\MigrateRollbackCommand`

Rolls back the most recent migration or migrations.

## Methods

### `__construct(Spider\Database\Migration\MigrationRunner $runner): mixed` {#migraterollbackcommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$runner` | `Spider\Database\Migration\MigrationRunner` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#migraterollbackcommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#migraterollbackcommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#migraterollbackcommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

