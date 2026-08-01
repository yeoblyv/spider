---
id: api.configparserinterface
title: ConfigParserInterface
slug: /api/configparserinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ConfigParserInterface**

# ConfigParserInterface

*Interface* · `Spider\Config\Parser\ConfigParserInterface`

Parses a configuration file format into an associative array.

## Methods

### `supports(string $filePath): bool` {#configparserinterface-supports}

Whether this parser handles the given file (typically by extension).

| Parameter | Type | Description |
|---|---|---|
| `$filePath` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `parse(string $filePath): array` {#configparserinterface-parse}

| Parameter | Type | Description |
|---|---|---|
| `$filePath` | `string` |  |

**Returns** `array<string, mixed>`
**Throws** `\RuntimeException` — On read or syntax errors.
**Since** 1.0.0

