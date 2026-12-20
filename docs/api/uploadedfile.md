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

PSR-7 uploaded file, backed either by the temporary file PHP wrote for an
upload or by a stream. A file whose upload failed (an error other than
UPLOAD_ERR_OK) has no content: its stream cannot be read and it cannot be
moved.

## Methods

### `__construct(Psr\Http\Message\StreamInterface|string $streamOrFile, ?int $size, int $error, ?string $clientFilename, ?string $clientMediaType): mixed` {#uploadedfile-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$streamOrFile` | `Psr\Http\Message\StreamInterface|string` | The content, or the path of the uploaded temporary file. |
| `$size` | `?int` |  |
| `$error` | `int` |  |
| `$clientFilename` | `?string` |  |
| `$clientMediaType` | `?string` |  |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When $error is not one of PHP's UPLOAD_ERR_* codes.
**Since** 1.0.0

### `getStream(): Psr\Http\Message\StreamInterface` {#uploadedfile-getstream}

**Returns** `Psr\Http\Message\StreamInterface`
**Throws** `\RuntimeException` — When the upload failed, the file was already moved, or the temporary file cannot be opened.
**Since** 1.0.0

### `moveTo(string $targetPath): void` {#uploadedfile-moveto}

| Parameter | Type | Description |
|---|---|---|
| `$targetPath` | `string` |  |

**Returns** `void`
**Throws** `\InvalidArgumentException` — When $targetPath is empty.
**Throws** `\RuntimeException` — When the upload failed, the file was already moved, or the file cannot be written to $targetPath.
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

