---
id: api.pathproviderinterface
title: PathProviderInterface
slug: /api/pathproviderinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PathProviderInterface**

# PathProviderInterface

*Interface* · `Spider\Path\PathProviderInterface`

Registry of named base directories used across the application.

## Methods

### `setBasePath(string $key, string $path): void` {#pathproviderinterface-setbasepath}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` | Path identifier, e.g. 'config', 'plugins'. |
| `$path` | `string` | Absolute directory path. |

**Returns** `void`
**Since** 1.0.0

### `getBasePath(string $key): string` {#pathproviderinterface-getbasepath}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When the key is not registered.
**Since** 1.0.0

### `getFilePath(string $key, string $fileName): string` {#pathproviderinterface-getfilepath}

Build a full path to a file inside a registered base directory.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$fileName` | `string` | Relative path or file name. |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When the key is not registered.
**Since** 1.0.0

