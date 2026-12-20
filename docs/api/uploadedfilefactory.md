---
id: api.uploadedfilefactory
title: UploadedFileFactory
slug: /api/uploadedfilefactory
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **UploadedFileFactory**

# UploadedFileFactory

*Class* · `Spider\Http\Factory\UploadedFileFactory`

PSR-17 factory for {@see UploadedFile} instances backed by a stream.

## Methods

### `createUploadedFile(Psr\Http\Message\StreamInterface $stream, ?int $size, int $error, ?string $clientFilename, ?string $clientMediaType): Psr\Http\Message\UploadedFileInterface` {#uploadedfilefactory-createuploadedfile}

Create an uploaded file over $stream. When $size is null the size is taken from the stream.

| Parameter | Type | Description |
|---|---|---|
| `$stream` | `Psr\Http\Message\StreamInterface` |  |
| `$size` | `?int` |  |
| `$error` | `int` |  |
| `$clientFilename` | `?string` |  |
| `$clientMediaType` | `?string` |  |

**Returns** `Psr\Http\Message\UploadedFileInterface`
**Throws** `\InvalidArgumentException` — When $error is not one of PHP's UPLOAD_ERR_* codes.
**Since** 1.0.0

