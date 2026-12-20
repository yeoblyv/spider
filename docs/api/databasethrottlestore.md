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

{@see ThrottleStoreInterface} backed by the database; see Migrations/ for the
`login_throttle` table this expects.
Attempt counts are exact under concurrent requests: the counter is changed
by a single UPDATE in the database, never by writing back a value computed
in PHP. increment() must not run inside a caller's transaction, because the
row for a new key is created by an INSERT that has to commit on its own.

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
**Throws** `\RuntimeException` — When the attempt cannot be recorded.
**Since** 1.0.0

### `clear(string $key): void` {#databasethrottlestore-clear}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `prune(DateTimeImmutable $before): int` {#databasethrottlestore-prune}

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int`
**Since** 1.0.0

