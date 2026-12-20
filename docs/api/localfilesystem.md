---
id: api.localfilesystem
title: LocalFilesystem
slug: /api/localfilesystem
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **LocalFilesystem**

# LocalFilesystem

*Class* · `Spider\Filesystem\LocalFilesystem`

Stores files on local disk, under $rootDir. Every path goes through
{@see SafePath::resolveInside()}, the same traversal guard the static file
server uses for request paths, since $path here can carry
"../../etc/passwd" just as well if it comes from user input (for example an
upload's original file name).
Paths are file paths, not URLs: '#', '+', spaces and Unicode are kept as
written. The characters : * ? " < > | and control characters are rejected
on every OS, because Windows cannot store them in a file name; rejecting
them everywhere keeps behaviour identical across platforms.

## Methods

### `__construct(string $rootDir, string $baseUrl): mixed` {#localfilesystem-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$rootDir` | `string` |  |
| `$baseUrl` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `write(string $path, string $contents, ?Spider\Filesystem\WriteOptions $options): void` {#localfilesystem-write}

Local storage keeps only the bytes: $options is accepted for the interface and not stored, since the web server decides the type of a file it serves.

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |
| `$contents` | `string` |  |
| `$options` | `?Spider\Filesystem\WriteOptions` |  |

**Returns** `void`
**Since** 1.0.0

### `read(string $path): string` {#localfilesystem-read}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `exists(string $path): bool` {#localfilesystem-exists}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `delete(string $path): void` {#localfilesystem-delete}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `url(string $path): string` {#localfilesystem-url}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string`
**Since** 1.0.0

