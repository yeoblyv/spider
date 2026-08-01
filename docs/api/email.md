---
id: api.email
title: Email
slug: /api/email
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Email**

# Email

*Class* · `Spider\Mail\Email`

An email to send: at least one of $textBody/$htmlBody must be set. Rejects CR/LF in $subject for the same header-injection reason as {@see Address}.

## Methods

### `__construct(Spider\Mail\Address $from, array $to, string $subject, ?string $textBody, ?string $htmlBody, array $cc, array $bcc, ?Spider\Mail\Address $replyTo): mixed` {#email-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$from` | `Spider\Mail\Address` |  |
| `$to` | `array` |  |
| `$subject` | `string` |  |
| `$textBody` | `?string` |  |
| `$htmlBody` | `?string` |  |
| `$cc` | `array` |  |
| `$bcc` | `array` |  |
| `$replyTo` | `?Spider\Mail\Address` |  |

**Returns** `mixed`
**Since** 1.0.0

### `envelopeRecipients(): array` {#email-enveloperecipients}

Every envelope recipient (to + cc + bcc) — what RCPT TO is sent for, distinct from the To/Cc headers shown in the message itself.

**Returns** `list<Address>`
**Since** 1.0.0

