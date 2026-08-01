---
id: api.input
title: Input
slug: /api/input
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Input**

# Input

*Class* · `Spider\Console\Input`

Parses argv (already without the script name and command name) into positional arguments and `--name`/`--name=value` options.

## Methods

### `__construct(array $argv): mixed` {#input-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$argv` | `array` |  |

**Returns** `mixed`
**Since** 1.0.0

### `argument(int $index): ?string` {#input-argument}

| Parameter | Type | Description |
|---|---|---|
| `$index` | `int` |  |

**Returns** `?string`
**Since** 1.0.0

### `arguments(): array` {#input-arguments}

**Returns** `list<string>`
**Since** 1.0.0

### `option(string $name, string|bool|null $default): string|bool|null` {#input-option}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |
| `$default` | `string|bool|null` |  |

**Returns** `string|bool|null`
**Since** 1.0.0

### `hasOption(string $name): bool` {#input-hasoption}

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

