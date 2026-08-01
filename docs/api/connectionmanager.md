---
id: api.connectionmanager
title: ConnectionManager
slug: /api/connectionmanager
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ConnectionManager**

# ConnectionManager

*Class* · `Spider\Database\ConnectionManager`

Resolves named database connections, lazily and once each, so an
application can configure more than one (a read replica, a legacy
database, a reporting warehouse) without any code hard-coding which one it
talks to. Registered connections are never shared globally: an instance of
this class is itself an explicit dependency, injected wherever needed.

## Methods

### `__construct(string $default): mixed` {#connectionmanager-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$default` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `register(string $name, callable $factory): void` {#connectionmanager-register}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$factory` | `callable` |  |

**Returns** `void`
**Since** 1.0.0

### `connection(?string $name): Spider\Database\DatabaseInterface` {#connectionmanager-connection}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `?string` |  |

**Returns** `Spider\Database\DatabaseInterface`
**Throws** `\RuntimeException` — When $name (or the default, if $name is null) is not registered.
**Since** 1.0.0

### `has(string $name): bool` {#connectionmanager-has}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

