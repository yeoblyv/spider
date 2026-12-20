---
id: api.streamsmtpconnection
title: StreamSmtpConnection
slug: /api/streamsmtpconnection
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **StreamSmtpConnection**

# StreamSmtpConnection

*Class* · `Spider\Mail\Smtp\StreamSmtpConnection`

{@see SmtpConnectionInterface} over a real TCP socket, via PHP's stream functions — no PHPMailer/Symfony Mailer, just sockets.

## Methods

### `connect(string $host, int $port, float $timeoutSeconds, bool $useTls): void` {#streamsmtpconnection-connect}

| Parameter | Type | Description |
|---|---|---|
| `$host` | `string` |  |
| `$port` | `int` |  |
| `$timeoutSeconds` | `float` |  |
| `$useTls` | `bool` |  |

**Returns** `void`
**Since** 1.0.0

### `write(string $data): void` {#streamsmtpconnection-write}

| Parameter | Type | Description |
|---|---|---|
| `$data` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `readLine(): string` {#streamsmtpconnection-readline}

**Returns** `string`
**Since** 1.0.0

### `enableCrypto(): void` {#streamsmtpconnection-enablecrypto}

**Returns** `void`
**Throws** `SmtpException` — When the server sent more data after its STARTTLS reply, or the TLS handshake fails.
**Since** 1.0.0

### `close(): void` {#streamsmtpconnection-close}

**Returns** `void`
**Since** 1.0.0

