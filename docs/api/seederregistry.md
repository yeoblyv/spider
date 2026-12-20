---
id: api.seederregistry
title: SeederRegistry
slug: /api/seederregistry
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SeederRegistry**

# SeederRegistry

*Class* · `Spider\Database\Seeding\SeederRegistry`

Ordered collection of seeders to run.

## Methods

### `add(Spider\Database\Seeding\SeederInterface $seeder): void` {#seederregistry-add}

| Parameter | Type | Description |
|---|---|---|
| `$seeder` | `Spider\Database\Seeding\SeederInterface` |  |

**Returns** `void`
**Since** 1.0.0

### `addPath(string $path): void` {#seederregistry-addpath}

Register a directory whose `*.php` files return SeederInterface instances.

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `all(): array` {#seederregistry-all}

**Returns** `SeederInterface[]`
**Since** 1.0.0

