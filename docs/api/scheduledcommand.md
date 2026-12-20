---
id: api.scheduledcommand
title: ScheduledCommand
slug: /api/scheduledcommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ScheduledCommand**

# ScheduledCommand

*Class* · `Spider\Console\Scheduling\ScheduledCommand`

One entry in a Schedule: a shell command line and the cron expression it runs on. Fluent helpers cover the common cases; cron() takes any 5-field expression directly.

## Methods

### `__construct(string $commandLine): mixed` {#scheduledcommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$commandLine` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `commandLine(): string` {#scheduledcommand-commandline}

**Returns** `string`
**Since** 1.0.0

### `expression(): string` {#scheduledcommand-expression}

**Returns** `string`
**Since** 1.0.0

### `cron(string $expression): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-cron}

Runs the command on a five-field cron schedule. The expression is checked here, so a mistake fails where the schedule is defined rather than when schedule:run evaluates it.

| Parameter | Type | Description |
|---|---|---|
| `$expression` | `string` |  |

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Throws** `\InvalidArgumentException` — When $expression is not a valid cron expression.
**Since** 1.0.0

### `everyMinute(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-everyminute}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `everyFiveMinutes(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-everyfiveminutes}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `everyFifteenMinutes(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-everyfifteenminutes}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `everyThirtyMinutes(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-everythirtyminutes}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `hourly(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-hourly}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `hourlyAt(int $minute): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-hourlyat}

| Parameter | Type | Description |
|---|---|---|
| `$minute` | `int` |  |

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `daily(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-daily}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `dailyAt(string $time): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-dailyat}

| Parameter | Type | Description |
|---|---|---|
| `$time` | `string` | "HH:MM", e.g. "13:30". |

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `weekly(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-weekly}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `monthly(): Spider\Console\Scheduling\ScheduledCommand` {#scheduledcommand-monthly}

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `isDueAt(DateTimeImmutable $now): bool` {#scheduledcommand-isdueat}

| Parameter | Type | Description |
|---|---|---|
| `$now` | `DateTimeImmutable` |  |

**Returns** `bool`
**Since** 1.0.0

