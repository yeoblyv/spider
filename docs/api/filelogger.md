---
id: api.filelogger
title: FileLogger
slug: /api/filelogger
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **FileLogger**

# FileLogger

*Class* · `Spider\Log\FileLogger`

## Methods

### `__construct(string $directory, string $channel, string $minLevel, ?Psr\Clock\ClockInterface $clock): mixed` {#filelogger-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$directory` | `string` |  |
| `$channel` | `string` |  |
| `$minLevel` | `string` |  |
| `$clock` | `?Psr\Clock\ClockInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `log(mixed $level, Stringable|string $message, array $context): void` {#filelogger-log}

| Parameter | Type | Description |
|---|---|---|
| `$level` | `mixed` |  |
| `$message` | `Stringable|string` |  |
| `$context` | `array` |  |

**Returns** `void`
**Throws** `InvalidArgumentException` — When $level is not a recognized PSR-3 level.
**Since** 1.0.0

