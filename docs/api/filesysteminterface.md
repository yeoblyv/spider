---
id: api.filesysteminterface
title: FilesystemInterface
slug: /api/filesysteminterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **FilesystemInterface**

# FilesystemInterface

*Interface* · `Spider\Filesystem\FilesystemInterface`

A storage abstraction for uploads (roadmap §5) — local disk or an S3-compatible object store behind the same contract.

## Methods

### `write(string $path, string $contents, ?Spider\Filesystem\WriteOptions $options): void` {#filesysteminterface-write}

Stores $contents at $path, replacing any existing file.

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |
| `$contents` | `string` |  |
| `$options` | `?Spider\Filesystem\WriteOptions` | Content metadata, such as the content type; stores that cannot keep it ignore it. |

**Returns** `void`
**Throws** `\InvalidArgumentException` — When $path escapes the storage root.
**Throws** `\RuntimeException` — When the write itself fails.
**Since** 1.0.0

### `read(string $path): string` {#filesysteminterface-read}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string`
**Throws** `\InvalidArgumentException` — When $path escapes the storage root. @throws \RuntimeException When $path does not exist or cannot be read.
**Since** 1.0.0

### `exists(string $path): bool` {#filesysteminterface-exists}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `bool`
**Throws** `\InvalidArgumentException` — When $path escapes the storage root.
**Since** 1.0.0

### `delete(string $path): void` {#filesysteminterface-delete}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `void`
**Throws** `\InvalidArgumentException` — When $path escapes the storage root.
**Since** 1.0.0

### `url(string $path): string` {#filesysteminterface-url}

A public URL for $path — not a guarantee the object is actually publicly readable, only how it would be addressed.

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string`
**Since** 1.0.0

