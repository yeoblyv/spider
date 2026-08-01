---
id: api.validationexception
title: ValidationException
slug: /api/validationexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ValidationException**

# ValidationException

*Class* · `Spider\Validation\ValidationException`

Thrown by {@see ValidatorInterface::validate()} on the first invalid schema; the API pipeline renders this as a 422 problem+json body.

## Methods

### `__construct(array $errors, string $message): mixed` {#validationexception-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$errors` | `array` | Field => failure messages. |
| `$message` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

