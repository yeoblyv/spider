---
id: api.errormessageredactor
title: ErrorMessageRedactor
slug: /api/errormessageredactor
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ErrorMessageRedactor**

# ErrorMessageRedactor

*Class* · `Spider\Database\MySQL\ErrorMessageRedactor`

Removes data values from MySQL driver error messages before they are
logged. A message such as "Duplicate entry 'alice@example.com' for key
'users.email'" echoes the offending value, and the driver does not escape
quotes inside it, so the boundaries of a single literal cannot be trusted.
Everything from the first single quote to the last one is therefore
replaced with one '?'.

## Methods

### `redact(string $message): string` {#errormessageredactor-redact}

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |

**Returns** `string`
**Since** 1.0.0

