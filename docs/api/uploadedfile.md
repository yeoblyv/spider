---
id: api.uploadedfile
title: UploadedFile
slug: /api/uploadedfile
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **UploadedFile**

# UploadedFile

*Class* · `Spider\Http\Message\UploadedFile`

## Methods

### `__construct(Psr\Http\Message\StreamInterface|string $streamOrFile, ?int $size, int $error, ?string $clientFilename, ?string $clientMediaType): mixed` {#uploadedfile-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$streamOrFile` | `Psr\Http\Message\StreamInterface|string` |  |
| `$size` | `?int` |  |
| `$error` | `int` |  |
| `$clientFilename` | `?string` |  |
| `$clientMediaType` | `?string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `getStream(): Psr\Http\Message\StreamInterface` {#uploadedfile-getstream}

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

### `moveTo(string $targetPath): void` {#uploadedfile-moveto}

| Parameter | Type | Description |
|---|---|---|
| `$targetPath` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `getSize(): ?int` {#uploadedfile-getsize}

**Returns** `?int`
**Since** 1.0.0

### `getError(): int` {#uploadedfile-geterror}

**Returns** `int`
**Since** 1.0.0

### `getClientFilename(): ?string` {#uploadedfile-getclientfilename}

**Returns** `?string`
**Since** 1.0.0

### `getClientMediaType(): ?string` {#uploadedfile-getclientmediatype}

**Returns** `?string`
**Since** 1.0.0

