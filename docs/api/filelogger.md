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

Writes PSR-3 entries to one file per channel and day,
`<channel>-YYYY-MM-DD.log` under the given directory.
An entry is one line, `[Y-m-d H:i:s] <channel>.<LEVEL>: <message> <context
as JSON>`, followed by continuation lines indented by two spaces when the
context holds an `exception`: a \Throwable (with up to five previous
exceptions) or the type/code/file/line/trace array Spider's error handlers
pass. Line breaks and other control characters in the message are
escaped, so logged input cannot start a line of its own.
Context values under keys that look secret (password, token, cookie,
authorization, ...) are written as `[redacted]`.
When the file cannot be opened or written, the entry goes to PHP's
error_log() instead, and the first such failure of a logger is announced
there once; log() never throws for an I/O problem. New directories get
$dirMode and new files $fileMode, applied with chmod() because the process
umask would otherwise reduce them.

## Methods

### `__construct(string $directory, string $channel, string $minLevel, ?Psr\Clock\ClockInterface $clock, int $fileMode, int $dirMode): mixed` {#filelogger-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$directory` | `string` |  |
| `$channel` | `string` |  |
| `$minLevel` | `string` | A PSR-3 level, case-insensitive; warn, err, crit and emerg are accepted as aliases. |
| `$clock` | `?Psr\Clock\ClockInterface` |  |
| `$fileMode` | `int` | Permissions for new log files. |
| `$dirMode` | `int` | Permissions for a log directory this logger creates. |

**Returns** `mixed`
**Throws** `InvalidArgumentException` — When $minLevel is not a recognized level.
**Since** 1.0.0 The $fileMode and $dirMode parameters, and validation of $minLevel.

### `log(mixed $level, Stringable|string $message, array $context): void` {#filelogger-log}

| Parameter | Type | Description |
|---|---|---|
| `$level` | `mixed` |  |
| `$message` | `Stringable|string` |  |
| `$context` | `array` |  |

**Returns** `void`
**Throws** `InvalidArgumentException` — When $level is not a recognized PSR-3 level.
**Since** 1.0.0

