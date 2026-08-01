---
id: api.identifier
title: Identifier
slug: /api/identifier
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Identifier**

# Identifier

*Class* · `Spider\Database\Identifier`

Allow-lists and quotes SQL identifiers (table and column names).
Identifiers cannot be bound as query parameters the way values can, so the
only safe defense against identifier injection is validating the string
against a strict allow-list before it ever reaches SQL (closes audit
finding F-06).

## Methods

### `quote(string $name): string` {#identifier-quote}

Validate $name and return it quoted for safe interpolation into SQL. Accepts a bare identifier or a "table.column" qualified pair.

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When $name is not a valid identifier.
**Since** 1.0.0

