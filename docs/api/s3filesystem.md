---
id: api.s3filesystem
title: S3Filesystem
slug: /api/s3filesystem
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **S3Filesystem**

# S3Filesystem

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Filesystem\S3\S3Filesystem`

An S3-compatible {@see FilesystemInterface} (roadmap §5's "local + S3-compatible"),
signed with {@see SigV4Signer} instead of aws-sdk-php. Path-style requests
only (`{endpoint}/{bucket}/{key}`) — the simpler of S3's two addressing
styles and the one every self-hosted S3-compatible store (MinIO, Ceph,
etc.) supports; virtual-hosted-style (`{bucket}.{endpoint}/{key}`) is not
implemented.

## Methods

### `__construct(Spider\Filesystem\Http\HttpClientInterface $http, Spider\Filesystem\S3\SigV4Signer $signer, Psr\Clock\ClockInterface $clock, string $endpoint, string $bucket, string $publicBaseUrl): mixed` {#s3filesystem-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$http` | `Spider\Filesystem\Http\HttpClientInterface` |  |
| `$signer` | `Spider\Filesystem\S3\SigV4Signer` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$endpoint` | `string` |  |
| `$bucket` | `string` |  |
| `$publicBaseUrl` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `write(string $path, string $contents, ?Spider\Filesystem\WriteOptions $options): void` {#s3filesystem-write}

Uploads with a Content-Type (application/octet-stream unless $options names one), an explicit Content-Length, also for an empty body, and the Cache-Control from $options. All three are part of the signature.

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |
| `$contents` | `string` |  |
| `$options` | `?Spider\Filesystem\WriteOptions` |  |

**Returns** `void`
**Since** 1.0.0

### `read(string $path): string` {#s3filesystem-read}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string`
**Since** 1.0.0

### `exists(string $path): bool` {#s3filesystem-exists}

True for a 2xx answer and false for 404. Any other status (403 for missing permissions, 5xx) says nothing about the object, so it is reported instead of being read as "missing".

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `bool`
**Throws** `\RuntimeException` — When the endpoint answers with a status other than 2xx or 404.
**Since** 1.0.0

### `delete(string $path): void` {#s3filesystem-delete}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `url(string $path): string` {#s3filesystem-url}

| Parameter | Type | Description |
|---|---|---|
| `$path` | `string` |  |

**Returns** `string`
**Since** 1.0.0

