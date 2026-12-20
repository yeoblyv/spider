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

A standard five-field cron expression: minute (0-59), hour (0-23), day of
month (1-31), month (1-12 or `JAN`-`DEC`) and day of week (0-7 or
`SUN`-`SAT`, where 0 and 7 are both Sunday). Names are three letters in
any case.
A field is a comma-separated list of items. An item is `*` for every value,
a value (`5`, `MON`) or an inclusive range (`1-5`, `MON-FRI`), optionally
followed by a step `/n` that keeps every n-th value from the start: after
`*` from the field's minimum, after a range up to its end, and after a
single value up to the field's maximum, so `5/15` in the minute field is
5, 20, 35 and 50. A step is a number from 1 to the field's maximum.
When both the day-of-month and the day-of-week field are restricted
(neither contains `*`), a day matches if either field matches, as in cron:
`0 0 1,15 * FRI` runs on the 1st, on the 15th and on every Friday.
Otherwise a day must match both fields, so the restricted one decides.
Anything else, such as `?`, `L`, `#`, macros like `@daily`, full names,
empty list items, reversed ranges or a value out of range, is rejected
when the expression is parsed.

## Methods

### `parse(string $expression): Spider\Console\Scheduling\CronExpression` {#cronexpression-parse}

| Parameter | Type | Description |
|---|---|---|
| `$expression` | `string` |  |

**Returns** `Spider\Console\Scheduling\CronExpression`
**Throws** `\InvalidArgumentException` — When $expression does not have exactly five fields, or a field holds anything but the syntax described on the class; the message names the field.
**Since** 1.0.0

### `matches(DateTimeImmutable $when): bool` {#cronexpression-matches}

Whether $when falls on a scheduled minute, read on its own wall clock; seconds are ignored.

| Parameter | Type | Description |
|---|---|---|
| `$when` | `DateTimeImmutable` |  |

**Returns** `bool`
**Since** 1.0.0

