---
id: api.connection
title: Connection
slug: /api/connection
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Connection**

# Connection

*Class* · `Spider\Database\MySQL\Connection`

PDO-backed MySQL connection.
Connects lazily on first use, not at construction, so building this object
(e.g. while assembling a request pipeline, before any request-level error
handling is active) never touches the network. Only an actual
query/transaction can fail against an unreachable database, and it fails
from inside whatever try/catch is already handling that request rather
than aborting bootstrap with an uncaught exception.
Driver exceptions are logged and rethrown as generic RuntimeExceptions so
that low-level messages (which may reference connection details) never reach
the caller or an error page.
{@see ConnectionOptions} selects a Unix socket, TLS and persistent
connections; by default it connects over TCP without TLS and the
connection does not outlive the request.

## Methods

### `__construct(string $host, string $database, string $username, string $password, int $port, Psr\Log\LoggerInterface $log, Spider\Database\MySQL\ConnectionOptions $options): mixed` {#connection-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$host` | `string` |  |
| `$database` | `string` |  |
| `$username` | `string` |  |
| `$password` | `string` |  |
| `$port` | `int` |  |
| `$log` | `Psr\Log\LoggerInterface` |  |
| `$options` | `Spider\Database\MySQL\ConnectionOptions` |  |

**Returns** `mixed`
**Since** 1.0.0

### `query(string $sql, array $params): PDOStatement` {#connection-query}

Logs the statement text and the number of bound values, never the values themselves; a driver error is logged with the values it echoes replaced by '?'.

| Parameter | Type | Description |
|---|---|---|
| `$sql` | `string` |  |
| `$params` | `array` |  |

**Returns** `PDOStatement`
**Since** 1.0.0

### `lastInsertId(): string` {#connection-lastinsertid}

**Returns** `string`
**Since** 1.0.0

### `beginTransaction(): bool` {#connection-begintransaction}

**Returns** `bool`
**Since** 1.0.0

### `commit(): bool` {#connection-commit}

**Returns** `bool`
**Since** 1.0.0

### `rollBack(): bool` {#connection-rollback}

**Returns** `bool`
**Since** 1.0.0

### `inTransaction(): bool` {#connection-intransaction}

Report whether the current PDO session has an open transaction. The connection remains lazy and is not opened by this method.

**Returns** `bool`
**Since** 1.0.0

### `transaction(callable $callback): mixed` {#connection-transaction}

| Parameter | Type | Description |
|---|---|---|
| `$callback` | `callable` |  |

**Returns** `mixed`
**Since** 1.0.0

