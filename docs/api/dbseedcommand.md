---
id: api.dbseedcommand
title: DbSeedCommand
slug: /api/dbseedcommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DbSeedCommand**

# DbSeedCommand

*Class* · `Spider\Console\Command\DbSeedCommand`

Runs the application's registered seeders.

## Methods

### `__construct(Spider\Database\Seeding\SeederRunner $runner): mixed` {#dbseedcommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$runner` | `Spider\Database\Seeding\SeederRunner` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#dbseedcommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#dbseedcommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#dbseedcommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

