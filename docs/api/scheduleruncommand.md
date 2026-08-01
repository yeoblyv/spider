---
id: api.scheduleruncommand
title: ScheduleRunCommand
slug: /api/scheduleruncommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ScheduleRunCommand**

# ScheduleRunCommand

*Class* · `Spider\Console\Command\ScheduleRunCommand`

Runs every scheduled command due at the current minute. Invoke this once a
minute from a real system cron entry (`* * * * * cd /path/to/app && php
bin/spider schedule:run`); it does not loop or sleep itself.
Tasks are defined in Private/App/schedule.php, which must return a
callable(Schedule): void — kept out of the framework itself since which
tasks to run, and when, is entirely application-specific.

## Methods

### `__construct(Spider\Path\PathProvider $paths, Psr\Clock\ClockInterface $clock, Spider\Console\Scheduling\ProcessRunnerInterface $runner): mixed` {#scheduleruncommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$paths` | `Spider\Path\PathProvider` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$runner` | `Spider\Console\Scheduling\ProcessRunnerInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#scheduleruncommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#scheduleruncommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#scheduleruncommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

