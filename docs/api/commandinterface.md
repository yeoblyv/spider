---
id: api.commandinterface
title: CommandInterface
slug: /api/commandinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CommandInterface**

# CommandInterface

*Interface* · `Spider\Console\CommandInterface`

## Methods

### `name(): string` {#commandinterface-name}

The name typed on the command line, e.g. "route:cache".

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#commandinterface-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#commandinterface-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int` — A process exit code (0 = success).
**Since** 1.0.0

