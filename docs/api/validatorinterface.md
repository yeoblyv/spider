---
id: api.validatorinterface
title: ValidatorInterface
slug: /api/validatorinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ValidatorInterface**

# ValidatorInterface

*Interface* · `Spider\Validation\ValidatorInterface`

Declarative schema validation (docs/security-and-api-spec.md §I.5, §I.10).

## Methods

### `validate(array $input, array $schema): array` {#validatorinterface-validate}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `array` |  |
| `$schema` | `array` | Field => pipe-delimited rules, e.g. "required|string|max:255". |

**Returns** `array<string, mixed>` — Only the fields declared in $schema — anything else in $input is dropped, which is also this framework's mass-assignment protection.
**Throws** `ValidationException` — When any field fails its rules.
**Since** 1.0.0

