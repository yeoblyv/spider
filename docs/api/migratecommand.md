---
id: api.migratecommand
title: MigrateCommand
slug: /api/migratecommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrateCommand**

# MigrateCommand

*Class* · `Spider\Console\Command\MigrateCommand`

Applies every pending migration.

## Methods

### `__construct(Spider\Database\Migration\MigrationRunner $runner): mixed` {#migratecommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$runner` | `Spider\Database\Migration\MigrationRunner` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#migratecommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#migratecommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#migratecommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

