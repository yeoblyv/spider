---
id: api.tokenkind
title: TokenKind
slug: /api/tokenkind
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenKind**

# TokenKind

*Enum* · `Spider\Security\Token\TokenKind`

Access tokens authenticate requests directly; refresh tokens exist only to be rotated via {@see TokenServiceInterface::rotate()}.

## Methods

### `cases(): array` {#tokenkind-cases}

**Returns** `array`
**Since** 1.0.0

### `from(string|int $value): static` {#tokenkind-from}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string|int` |  |

**Returns** `static`
**Since** 1.0.0

### `tryFrom(string|int $value): ?static` {#tokenkind-tryfrom}

| Parameter | Type | Description |
|---|---|---|
| `$value` | `string|int` |  |

**Returns** `?static`
**Since** 1.0.0

