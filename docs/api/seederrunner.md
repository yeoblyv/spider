---
id: api.seederrunner
title: SeederRunner
slug: /api/seederrunner
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SeederRunner**

# SeederRunner

*Class* · `Spider\Database\Seeding\SeederRunner`

Runs every registered seeder, each inside its own transaction.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Spider\Database\Seeding\SeederRegistry $registry): mixed` {#seederrunner-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$registry` | `Spider\Database\Seeding\SeederRegistry` |  |

**Returns** `mixed`
**Since** 1.0.0

### `run(): int` {#seederrunner-run}

**Returns** `int` — The number of seeders run.
**Since** 1.0.0

