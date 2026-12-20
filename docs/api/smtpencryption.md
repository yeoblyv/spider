---
id: api.smtpencryption
title: SmtpEncryption
slug: /api/smtpencryption
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SmtpEncryption**

# SmtpEncryption

*Enum* · `Spider\Mail\Smtp\SmtpEncryption`

How {@see SmtpMailer} protects its connection to the SMTP server.
`Tls` is implicit TLS, the port-465 style. Some other frameworks use the
name "tls" for STARTTLS on port 587, which is `StartTls` here.

## Methods

### `fromString(string $value): Spider\Mail\Smtp\SmtpEncryption` {#smtpencryption-fromstring}

Parses a MAIL_ENCRYPTION setting, ignoring case and surrounding whitespace. `starttls` and an empty value give StartTls, `tls` and `ssl` give implicit Tls, and `none` gives None. The exception message names the accepted values, never the received one.

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string` |  |

**Returns** `Spider\Mail\Smtp\SmtpEncryption`
**Throws** `\InvalidArgumentException` — When $value is none of those.
**Since** 1.0.0

### `cases(): array` {#smtpencryption-cases}

**Returns** `array`
**Since** 1.0.0

