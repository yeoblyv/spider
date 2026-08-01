---
id: api.cronexpression
title: CronExpression
slug: /api/cronexpression
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **CronExpression**

# CronExpression

*Class* · `Spider\Console\Scheduling\CronExpression`

A standard 5-field cron expression (minute hour day-of-month month
day-of-week), supporting the wildcard, exact values, lists ("1,2,3"),
ranges ("1-5"), and steps ("star-slash-5", "1-10/2").

## Methods

### `parse(string $expression): Spider\Console\Scheduling\CronExpression` {#cronexpression-parse}

| Parameter | Type | Description |
|---|---|---|
| `$expression` | `string` |  |

**Returns** `Spider\Console\Scheduling\CronExpression`
**Throws** `\InvalidArgumentException` — When $expression doesn't have exactly 5 fields, or a field's value is out of range.
**Since** 1.0.0

### `matches(DateTimeImmutable $when): bool` {#cronexpression-matches}

| Parameter | Type | Description |
|---|---|---|
| `$when` | `DateTimeImmutable` |  |

**Returns** `bool`
**Since** 1.0.0

