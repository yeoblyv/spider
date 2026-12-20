---
id: api.pluginmanager
title: PluginManager
slug: /api/pluginmanager
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **PluginManager**

# PluginManager

*Class* · `Spider\Plugin\PluginManager`

Runs the two plugin phases in order: register() on every plugin, then
boot() on every plugin, each phase once.
Because no plugin boots before every plugin has registered, a plugin's
boot() can use a service that a plugin later in the list binds.

## Methods

### `__construct(array $plugins): mixed` {#pluginmanager-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$plugins` | `array` | In the order both phases run, usually {@see ComposerPluginDiscovery::discover()}. |

**Returns** `mixed`
**Throws** `\InvalidArgumentException` — When an entry is not a PluginInterface.
**Since** 1.0.0

### `register(Spider\Container\ContainerInterface $container): void` {#pluginmanager-register}

Call register() on every plugin, in order.

| Parameter | Type | Description |
|---|---|---|
| `$container` | `Spider\Container\ContainerInterface` |  |

**Returns** `void`
**Throws** `\LogicException` — When the plugins were already registered.
**Since** 1.0.0

### `boot(Spider\Container\ContainerInterface $container): void` {#pluginmanager-boot}

Call boot() on every plugin, in order.

| Parameter | Type | Description |
|---|---|---|
| `$container` | `Spider\Container\ContainerInterface` |  |

**Returns** `void`
**Throws** `\LogicException` — When the plugins were not registered yet, or were already booted.
**Since** 1.0.0

### `plugins(): array` {#pluginmanager-plugins}

The plugins, in the order both phases run.

**Returns** `list<PluginInterface>`
**Since** 1.0.0

