---
id: api.sigv4signer
title: SigV4Signer
slug: /api/sigv4signer
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **SigV4Signer**

# SigV4Signer

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Filesystem\S3\SigV4Signer`

AWS Signature Version 4, hand-rolled with PHP's built-in `hash`/`hash_hmac`
(SHA-256/HMAC-SHA256) — no aws-sdk-php dependency, the same "build the
primitive" call made for the queue drivers and the SMTP mailer. Signs a
single request per call; a pure function of its arguments (no clock or I/O
of its own), so a caller supplies $now explicitly for deterministic tests.

## Methods

### `__construct(string $accessKeyId, string $secretAccessKey, string $region, string $service): mixed` {#sigv4signer-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$accessKeyId` | `string` |  |
| `$secretAccessKey` | `string` |  |
| `$region` | `string` |  |
| `$service` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `sign(string $method, string $host, string $canonicalUri, string $canonicalQueryString, array $additionalHeaders, string $payload, DateTimeImmutable $now): array` {#sigv4signer-sign}

| Parameter | Type | Description |
|---|---|---|
| `$method` | `string` |  |
| `$host` | `string` |  |
| `$canonicalUri` | `string` |  |
| `$canonicalQueryString` | `string` |  |
| `$additionalHeaders` | `array` | Extra headers to sign, lower-cased names (host/x-amz-date/x-amz-content-sha256 are added automatically). |
| `$payload` | `string` |  |
| `$now` | `DateTimeImmutable` | The signing time in any timezone; it is signed as UTC. |

**Returns** `array<string, string>` — Every header to send, including the computed Authorization header.
**Since** 1.0.0

