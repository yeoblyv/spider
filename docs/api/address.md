---
id: api.address
title: Address
slug: /api/address
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Address**

# Address

*Class* · `Spider\Mail\Address`

An email address with an optional display name. Rejects CR/LF in either
field — the classic SMTP/mail-header injection vector (an attacker-supplied
name like "Bob\r\nBcc: attacker@evil.com" would otherwise smuggle extra
headers/recipients into the message once formatted into a header line).

## Methods

### `__construct(string $email, ?string $name): mixed` {#address-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$email` | `string` |  |
| `$name` | `?string` |  |

**Returns** `mixed`
**Since** 1.0.0

