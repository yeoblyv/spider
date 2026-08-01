---
id: api.mailerinterface
title: MailerInterface
slug: /api/mailerinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MailerInterface**

# MailerInterface

*Interface* · `Spider\Mail\MailerInterface`

## Methods

### `send(Spider\Mail\Email $email): void` {#mailerinterface-send}

| Parameter | Type | Description |
|---|---|---|
| `$email` | `Spider\Mail\Email` |  |

**Returns** `void`
**Throws** `\RuntimeException` — When the mailer's transport rejects or fails to deliver the message.
**Since** 1.0.0

