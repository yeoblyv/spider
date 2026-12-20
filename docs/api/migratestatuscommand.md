---
id: api.migratestatuscommand
title: MigrateStatusCommand
slug: /api/migratestatuscommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrateStatusCommand**

# MigrateStatusCommand

*Class* · `Spider\Console\Command\MigrateStatusCommand`

Prints the applied and pending migration versions.

## Methods

### `__construct(Spider\Database\Migration\MigrationRunner $runner): mixed` {#migratestatuscommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$runner` | `Spider\Database\Migration\MigrationRunner` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#migratestatuscommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#migratestatuscommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#migratestatuscommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

