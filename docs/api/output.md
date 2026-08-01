---
id: api.output
title: Output
slug: /api/output
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Output**

# Output

*Class* · `Spider\Console\Output`

Minimal console output: plain lines to stdout/stderr, with color applied only when the output stream is a real terminal and NO_COLOR isn't set.

## Methods

### `__construct(mixed $stdout, mixed $stderr): mixed` {#output-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$stdout` | `resource|null` | Defaults to the real STDOUT; a test passes a memory stream instead. |
| `$stderr` | `resource|null` | Defaults to the real STDERR; a test passes a memory stream instead. |

**Returns** `mixed`
**Since** 1.0.0

### `line(string $text): void` {#output-line}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `info(string $text): void` {#output-info}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `warn(string $text): void` {#output-warn}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `error(string $text): void` {#output-error}

| Parameter | Type | Description |
|---|---|---|
| `$text` | `string` |  |

**Returns** `void`
**Since** 1.0.0

