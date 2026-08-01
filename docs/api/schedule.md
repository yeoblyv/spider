---
id: api.schedule
title: Schedule
slug: /api/schedule
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Schedule**

# Schedule

*Class* · `Spider\Console\Scheduling\Schedule`

An application's recurring tasks, built once per {@see \Spider\Console\Command\ScheduleRunCommand}
invocation from its schedule definition. Fluent: `$schedule->command('php bin/spider route:cache')->daily();`.

## Methods

### `command(string $commandLine): Spider\Console\Scheduling\ScheduledCommand` {#schedule-command}

| Parameter | Type | Description |
|---|---|---|
| `$commandLine` | `string` |  |

**Returns** `Spider\Console\Scheduling\ScheduledCommand`
**Since** 1.0.0

### `commands(): array` {#schedule-commands}

**Returns** `list<ScheduledCommand>`
**Since** 1.0.0

### `due(DateTimeImmutable $now): array` {#schedule-due}

| Parameter | Type | Description |
|---|---|---|
| `$now` | `DateTimeImmutable` |  |

**Returns** `list<ScheduledCommand>` — Every command due to run at $now.
**Since** 1.0.0

