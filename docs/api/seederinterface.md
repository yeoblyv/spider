---
id: api.seederinterface
title: SeederInterface
slug: /api/seederinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SeederInterface**

# SeederInterface

*Interface* · `Spider\Database\Seeding\SeederInterface`

Inserts sample or default data. Unlike a migration, a seeder is not version-tracked; running it again is the seeder's own responsibility to make safe.

## Methods

### `run(Spider\Database\DatabaseInterface $db): void` {#seederinterface-run}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |

**Returns** `void`
**Since** 1.0.0

