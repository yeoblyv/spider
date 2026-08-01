---
id: api.containercachecommand
title: ContainerCacheCommand
slug: /api/containercachecommand
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ContainerCacheCommand**

# ContainerCacheCommand

*Class* · `Spider\Console\Command\ContainerCacheCommand`

Warms the recipe map {@see Container::warmRecipesFor()} needs — every CONTROLLER route's class, and everything each one transitively autowires.

## Methods

### `__construct(Spider\Container\Container $container, Spider\Routing\RouteCollection $routes, Spider\Container\AutowiringCache $cache): mixed` {#containercachecommand-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$container` | `Spider\Container\Container` |  |
| `$routes` | `Spider\Routing\RouteCollection` |  |
| `$cache` | `Spider\Container\AutowiringCache` |  |

**Returns** `mixed`
**Since** 1.0.0

### `name(): string` {#containercachecommand-name}

**Returns** `string`
**Since** 1.0.0

### `description(): string` {#containercachecommand-description}

**Returns** `string`
**Since** 1.0.0

### `handle(Spider\Console\Input $input, Spider\Console\Output $output): int` {#containercachecommand-handle}

| Parameter | Type | Description |
|---|---|---|
| `$input` | `Spider\Console\Input` |  |
| `$output` | `Spider\Console\Output` |  |

**Returns** `int`
**Since** 1.0.0

