---
id: api.migrationinterface
title: MigrationInterface
slug: /api/migrationinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrationInterface**

# MigrationInterface

*Interface* · `Spider\Database\Migration\MigrationInterface`

A single reversible schema change.
A migration file returns an instance directly (an anonymous class
implementing this interface is the expected shape) rather than being
discovered by guessing a class name from the filename; see
{@see MigrationRegistry}.

## Methods

### `up(Spider\Database\DatabaseInterface $db): void` {#migrationinterface-up}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |

**Returns** `void`
**Since** 1.0.0

### `down(Spider\Database\DatabaseInterface $db): void` {#migrationinterface-down}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |

**Returns** `void`
**Since** 1.0.0

