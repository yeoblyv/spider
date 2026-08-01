---
id: api.stream
title: Stream
slug: /api/stream
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Stream**

# Stream

*Class* · `Spider\Http\Message\Stream`

PSR-7 stream wrapping a PHP stream resource.
Readable/writable/seekable are derived once from the resource's mode at
construction (the same approach every PSR-7 reference implementation
takes), rather than probed on every call.

## Methods

### `__construct(mixed $resource): mixed` {#stream-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$resource` | `resource` |  |

**Returns** `mixed`
**Since** 1.0.0

### `fromString(string $content): Spider\Http\Message\Stream` {#stream-fromstring}

Build a stream from an in-memory string, without touching the filesystem.

| Parameter | Type | Description |
|---|---|---|
| `$content` | `string` |  |

**Returns** `Spider\Http\Message\Stream`
**Since** 1.0.0

### `__toString(): string` {#stream-__tostring}

**Returns** `string`
**Since** 1.0.0

### `close(): void` {#stream-close}

**Returns** `void`
**Since** 1.0.0

### `detach(): mixed` {#stream-detach}

**Returns** `mixed`
**Since** 1.0.0

### `getSize(): ?int` {#stream-getsize}

**Returns** `?int`
**Since** 1.0.0

### `tell(): int` {#stream-tell}

**Returns** `int`
**Since** 1.0.0

### `eof(): bool` {#stream-eof}

**Returns** `bool`
**Since** 1.0.0

### `isSeekable(): bool` {#stream-isseekable}

**Returns** `bool`
**Since** 1.0.0

### `seek(int $offset, int $whence): void` {#stream-seek}

| Parameter | Type | Description |
|---|---|---|
| `$offset` | `int` |  |
| `$whence` | `int` |  |

**Returns** `void`
**Since** 1.0.0

### `rewind(): void` {#stream-rewind}

**Returns** `void`
**Since** 1.0.0

### `isWritable(): bool` {#stream-iswritable}

**Returns** `bool`
**Since** 1.0.0

### `write(string $string): int` {#stream-write}

| Parameter | Type | Description |
|---|---|---|
| `$string` | `string` |  |

**Returns** `int`
**Since** 1.0.0

### `isReadable(): bool` {#stream-isreadable}

**Returns** `bool`
**Since** 1.0.0

### `read(int $length): string` {#stream-read}

| Parameter | Type | Description |
|---|---|---|
| `$length` | `int` |  |

**Returns** `string`
**Since** 1.0.0

### `getContents(): string` {#stream-getcontents}

**Returns** `string`
**Since** 1.0.0

### `getMetadata(?string $key): mixed` {#stream-getmetadata}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `?string` |  |

**Returns** `($key is null ? array<string, mixed> : mixed)`
**Since** 1.0.0

