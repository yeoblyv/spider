---
id: api.smtpconnectioninterface
title: SmtpConnectionInterface
slug: /api/smtpconnectioninterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SmtpConnectionInterface**

# SmtpConnectionInterface

*Interface* · `Spider\Mail\Smtp\SmtpConnectionInterface`

The raw transport {@see SmtpMailer} speaks the SMTP protocol over — kept
as its own small interface (the same call made for {@see \Spider\Redis\RedisClientInterface}
and {@see \Spider\Console\Scheduling\ProcessRunnerInterface}) so tests can
fake an SMTP server's replies entirely in memory instead of needing a real
socket or SMTP server.

## Methods

### `connect(string $host, int $port, float $timeoutSeconds, bool $useTls): void` {#smtpconnectioninterface-connect}

| Parameter | Type | Description |
|---|---|---|
| `$host` | `string` |  |
| `$port` | `int` |  |
| `$timeoutSeconds` | `float` |  |
| `$useTls` | `bool` |  |

**Returns** `void`
**Throws** `SmtpException` — When the connection cannot be established.
**Since** 1.0.0

### `write(string $data): void` {#smtpconnectioninterface-write}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `readLine(): string` {#smtpconnectioninterface-readline}

One line of the server's response, with the trailing CRLF stripped. @throws SmtpException On EOF or a read error.

**Returns** `string`
**Since** 1.0.0

### `enableCrypto(): void` {#smtpconnectioninterface-enablecrypto}

Upgrades an already-open plaintext connection to TLS (the STARTTLS handshake).

**Returns** `void`
**Since** 1.0.0

### `close(): void` {#smtpconnectioninterface-close}

**Returns** `void`
**Since** 1.0.0

