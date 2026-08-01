---
id: api.logmailer
title: LogMailer
slug: /api/logmailer
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **LogMailer**

# LogMailer

*Class* · `Spider\Mail\LogMailer`

Writes each message to the application log instead of sending it — a dev-environment drop-in for {@see \Spider\Mail\Smtp\SmtpMailer}, same role as Stage 6's LogSpanExporter for tracing.

## Methods

### `__construct(Psr\Log\LoggerInterface $logger): mixed` {#logmailer-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$logger` | `Psr\Log\LoggerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `send(Spider\Mail\Email $email): void` {#logmailer-send}

| Parameter | Type | Description |
|---|---|---|
| `$email` | `Spider\Mail\Email` |  |

**Returns** `void`
**Since** 1.0.0

