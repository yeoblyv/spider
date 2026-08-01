---
id: api.migrationregistry
title: MigrationRegistry
slug: /api/migrationregistry
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrationRegistry**

# MigrationRegistry

*Class* · `Spider\Database\Migration\MigrationRegistry`

Discovers migration files across registered paths. A plugin registers its
own migrations directory via {@see addPath()} (see docs/plugin-architecture.md §2.7).
Each `*.php` file under a registered path is `require`d and must return a
{@see MigrationInterface} instance — typically an anonymous class — with
the filename (without extension) used as its version identifier. A
timestamp-prefixed filename (e.g. `2026_07_31_120000_create_articles_table.php`)
keeps versions in chronological, lexicographically-sortable order.

## Methods

### `addPath(string $path): void` {#migrationregistry-addpath}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `all(): array` {#migrationregistry-all}

Every discovered migration, keyed by version and sorted ascending — the order they apply in.

**Returns** `array<string, MigrationInterface>`
**Throws** `\RuntimeException` — On a duplicate version or a file that does not return a MigrationInterface.
**Since** 1.0.0

