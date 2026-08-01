---
id: api.fileconfig
title: FileConfig
slug: /api/fileconfig
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **FileConfig**

# FileConfig

*Class* · `Spider\Config\FileConfig`

Loads configuration from one or more files, selecting a parser per file.
Later files shallow-merge over earlier ones.

## Methods

### `__construct(array $filePaths, array $parsers): mixed` {#fileconfig-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$filePaths` | `array` |  |
| `$parsers` | `array` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When no parser supports a given file.
**Since** 1.0.0

### `get(string $key): mixed` {#fileconfig-get}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(string $key): bool` {#fileconfig-has}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `all(): array` {#fileconfig-all}

**Returns** `array<string, mixed>` — Every loaded setting, e.g. for ConfigCache to snapshot.
**Since** 1.0.0

