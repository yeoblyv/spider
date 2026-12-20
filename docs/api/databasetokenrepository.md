---
id: api.databasetokenrepository
title: DatabaseTokenRepository
slug: /api/databasetokenrepository
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DatabaseTokenRepository**

# DatabaseTokenRepository

*Class* · `Spider\Security\Token\DatabaseTokenRepository`

{@see TokenRepositoryInterface} backed by the query builder; see Migrations/ for the `tokens` table this expects.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Psr\Clock\ClockInterface $clock, string $table): mixed` {#databasetokenrepository-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$table` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `insert(Spider\Security\Token\TokenRecord $record): void` {#databasetokenrepository-insert}

| Parameter | Type | Description |
|---|---|---|
| `$record` | `Spider\Security\Token\TokenRecord` |  |

**Returns** `void`
**Since** 1.0.0

### `findByHash(string $hash): ?Spider\Security\Token\TokenRecord` {#databasetokenrepository-findbyhash}

| Parameter | Type | Description |
|---|---|---|
| `$hash` | `string` |  |

**Returns** `?Spider\Security\Token\TokenRecord`
**Since** 1.0.0

### `revokeById(string $id): void` {#databasetokenrepository-revokebyid}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `revokeIfActive(string $id): bool` {#databasetokenrepository-revokeifactive}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `revokeByFamily(string $family): void` {#databasetokenrepository-revokebyfamily}

| Parameter | Type | Description |
|---|---|---|
| `$family` | `string` |  |

**Returns** `void`
**Since** 1.0.0

