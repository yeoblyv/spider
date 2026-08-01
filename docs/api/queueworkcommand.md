---
id: api.queueworkcommand
title: QueueWorkCommand
slug: /api/queueworkcommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **QueueWorkCommand**

# QueueWorkCommand

*Class* · `Spider\Console\Command\QueueWorkCommand`

Runs a worker loop against a {@see QueueInterface} queue: pop a job,
handle() it, delete() it on success or release() it (retry-with-backoff,
or dead-letter once attempts are exhausted) on failure.
Bounded run modes exist for scripting/CI and for scheduler wiring
(`schedule.php` can run `queue:work --once` every minute instead of
keeping a long-lived worker process running): `--once` processes at most
one job then exits; `--max-jobs=N` exits after N jobs. With neither, this
loops until killed, sleeping `--sleep` seconds (default 1) between empty
polls.

## Methods

### `__construct(Spider\Queue\QueueInterface $queue): mixed` {#queueworkcommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$queue` | `Spider\Queue\QueueInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#queueworkcommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#queueworkcommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#queueworkcommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

