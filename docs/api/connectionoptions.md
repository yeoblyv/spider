---
id: api.connectionoptions
title: ConnectionOptions
slug: /api/connectionoptions
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ConnectionOptions**

# ConnectionOptions

*Class* · `Spider\Database\MySQL\ConnectionOptions`

How {@see Connection} reaches the MySQL server: over TCP or a Unix socket,
with or without TLS, and whether PHP keeps the connection open between
requests.
TLS is on when $sslCa names the CA certificate file that signed the
server's certificate. The server certificate and its host name are then
verified against it unless $sslVerifyServerCert is false.
Persistent connections are off by default. A persistent connection keeps
its session state for the next request served by the same PHP process:
user variables, session settings, temporary tables and named locks.

## Methods

### `__construct(?string $unixSocket, ?string $sslCa, bool $sslVerifyServerCert, bool $persistent): mixed` {#connectionoptions-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$unixSocket` | `?string` | Path of the server's Unix socket; the host and port are then not used. |
| `$sslCa` | `?string` | Path of the CA certificate file; null connects without TLS. |
| `$sslVerifyServerCert` | `bool` | Whether the server certificate must be valid for the host; used only with $sslCa. |
| `$persistent` | `bool` | Whether PHP keeps the connection open for later requests. |

**Returns** `mixed`
**Since** 1.0.0

### `dsn(string $host, int $port, string $database): string` {#connectionoptions-dsn}

The pdo_mysql DSN for the database, always with the utf8mb4 character set. With a Unix socket the DSN names no host, so the driver uses the socket instead of TCP.

| Parameter | Type | Description |
|---|---|---|
| `$host` | `string` |  |
| `$port` | `int` |  |
| `$database` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `pdoAttributes(): array` {#connectionoptions-pdoattributes}

The PDO driver options: exceptions on errors, associative fetches, native prepared statements, the persistent flag and, with a CA file, the TLS options.

**Returns** `array<int, mixed>`
**Throws** `\RuntimeException` — When TLS is requested but the pdo_mysql extension is not loaded.
**Since** 1.0.0

