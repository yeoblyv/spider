---
id: api.application
title: Application
slug: /api/application
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Application**

# Application

*Class* · `Spider\Console\Application`

The `spider` console kernel: registers commands, dispatches argv to one, prints help.

## Methods

### `register(Spider\Console\CommandInterface $command): void` {#application-register}

| Parameter | Type | Description |
|---|---|---|
| `$command` | `Spider\Console\CommandInterface` |  |

**Returns** `void`
**Since** 1.0.0

### `run(array $argv, Spider\Console\Output $output): int` {#application-run}

| Parameter | Type | Description |
|---|---|---|
| `$argv` | `array` | Everything after the script name (i.e. $argv without index 0). |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

