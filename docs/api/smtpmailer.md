---
id: api.smtpmailer
title: SmtpMailer
slug: /api/smtpmailer
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SmtpMailer**

# SmtpMailer

*Class* · `Spider\Mail\Smtp\SmtpMailer`

A hand-rolled SMTP client (RFC 5321) over a raw socket — no PHPMailer or
Symfony Mailer dependency, the same "build the primitive, not the SDK"
call made elsewhere in Stage 6/7 (tracing, the queue drivers).
Bodies are always base64-encoded (Content-Transfer-Encoding: base64):
simpler and safer than quoted-printable over a raw socket, and — since
base64's alphabet contains no ".", it also sidesteps DATA's dot-stuffing
ambiguity for the body entirely. The full message is still dot-stuffed
(RFC 5321 §4.5.2) before sending as a matter of correctness, since a
caller-supplied header value is not guaranteed to avoid a leading ".".
Subjects and display names containing non-ASCII text are RFC 2047
encoded-words (`=?UTF-8?B?...?=`) — as a single word, so this does not
implement RFC 2047's 75-character-per-word splitting for very long values.
The connection uses STARTTLS unless another {@see SmtpEncryption} is given;
a server that does not accept STARTTLS fails the send instead of falling
back to plaintext. Credentials are sent only over TLS, or in plaintext to a
relay on the same machine (localhost, 127.0.0.1 or ::1).

## Methods

### `__construct(Spider\Mail\Smtp\SmtpConnectionInterface $connection, string $host, int $port, Spider\Mail\Smtp\SmtpEncryption $encryption, string $heloDomain, ?string $username, ?string $password, float $timeoutSeconds): mixed` {#smtpmailer-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$connection` | `Spider\Mail\Smtp\SmtpConnectionInterface` |  |
| `$host` | `string` |  |
| `$port` | `int` |  |
| `$encryption` | `Spider\Mail\Smtp\SmtpEncryption` |  |
| `$heloDomain` | `string` |  |
| `$username` | `?string` |  |
| `$password` | `?string` |  |
| `$timeoutSeconds` | `float` |  |

**Returns** `mixed`
**Since** 1.0.0

### `send(Spider\Mail\Email $email): void` {#smtpmailer-send}

| Parameter | Type | Description |
|---|---|---|
| `$email` | `Spider\Mail\Email` |  |

**Returns** `void`
**Throws** `SmtpException` — When credentials would be sent without TLS to a host other than a loopback relay, the connection fails, or the server rejects a command.
**Since** 1.0.0

