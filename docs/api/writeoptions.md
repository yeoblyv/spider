---
id: api.writeoptions
title: WriteOptions
slug: /api/writeoptions
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **WriteOptions**

# WriteOptions

*Class* · `Spider\Filesystem\WriteOptions`

Metadata for {@see FilesystemInterface::write()}.
Stores that keep metadata with an object, such as S3, send it with the
upload. Local storage writes only the bytes: the web server decides the
type of a file it serves.

## Methods

### `__construct(?string $contentType, ?string $cacheControl): mixed` {#writeoptions-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$contentType` | `?string` | The media type, such as "image/png"; null lets the store choose its default. |
| `$cacheControl` | `?string` | A Cache-Control value served with the object, or null for none. |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When a value is empty or contains a control character such as CR, LF or NUL.
**Since** 1.0.0

