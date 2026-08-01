---
id: api.databasethrottlestore
title: DatabaseThrottleStore
slug: /api/databasethrottlestore
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **DatabaseThrottleStore**

# DatabaseThrottleStore

*Class* · `Spider\Security\Auth\Throttle\DatabaseThrottleStore`

{@see ThrottleStoreInterface} backed by the query builder; see Migrations/ for the `login_throttle` table this expects.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, string $table): mixed` {#databasethrottlestore-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$table` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `get(string $key): ?Spider\Security\Auth\Throttle\ThrottleState` {#databasethrottlestore-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `?Spider\Security\Auth\Throttle\ThrottleState`
**Since** 1.0.0

### `increment(string $key, DateTimeImmutable $when): Spider\Security\Auth\Throttle\ThrottleState` {#databasethrottlestore-increment}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$when` | `DateTimeImmutable` |  |

**Returns** `Spider\Security\Auth\Throttle\ThrottleState`
**Since** 1.0.0

### `clear(string $key): void` {#databasethrottlestore-clear}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

