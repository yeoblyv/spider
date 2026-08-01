---
id: api.streamfactory
title: StreamFactory
slug: /api/streamfactory
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **StreamFactory**

# StreamFactory

*Class* · `Spider\Http\Factory\StreamFactory`

## Methods

### `createStream(string $content): Psr\Http\Message\StreamInterface` {#streamfactory-createstream}

| Parameter | Type | Description |
|---|---|---|
| `$content` | `string` |  |

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

### `createStreamFromFile(string $filename, string $mode): Psr\Http\Message\StreamInterface` {#streamfactory-createstreamfromfile}

| Parameter | Type | Description |
|---|---|---|
| `$filename` | `string` |  |
| `$mode` | `string` |  |

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

### `createStreamFromResource(mixed $resource): Psr\Http\Message\StreamInterface` {#streamfactory-createstreamfromresource}

| Parameter | Type | Description |
|---|---|---|
| `$resource` | `resource` |  |

**Returns** `Psr\Http\Message\StreamInterface`
**Since** 1.0.0

