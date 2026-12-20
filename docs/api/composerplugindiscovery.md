---
id: api.composerplugindiscovery
title: ComposerPluginDiscovery
slug: /api/composerplugindiscovery
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ComposerPluginDiscovery**

# ComposerPluginDiscovery

*Class* · `Spider\Plugin\ComposerPluginDiscovery`

Finds the plugins among the installed Composer packages: every package of
type `spider-plugin` whose composer.json names its entry class in
`extra.spider.plugin`.
It reads the array Composer writes to vendor/composer/installed.php
(Composer 2.1 or later) and each plugin's composer.json, and writes
nothing. Plugins come back sorted by package name, so the order does not
depend on how Composer listed them.

## Methods

### `__construct(array $installed): mixed` {#composerplugindiscovery-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$installed` | `array` | The array vendor/composer/installed.php returns. |

**Returns** `mixed`
**Since** 1.0.0

### `fromVendorDir(string $vendorDir): Spider\Plugin\ComposerPluginDiscovery` {#composerplugindiscovery-fromvendordir}

Read the installed packages of the application whose Composer vendor directory is $vendorDir.

| Parameter | Type | Description |
|---|---|---|
| `$vendorDir` | `string` | The directory that holds composer/installed.php. |

**Returns** `Spider\Plugin\ComposerPluginDiscovery`
**Throws** `PluginException` — When vendor/composer/installed.php is missing or malformed.
**Since** 1.0.0

### `discover(): array` {#composerplugindiscovery-discover}

Instantiate the entry class of every installed plugin, in package-name order. Every plugin is checked before any is instantiated. Packages that Composer only replaces or provides, and metapackages, have no install path and are skipped. The root package is listed once, like any other package.

**Returns** `list<PluginInterface>`
**Throws** `PluginException` — When a plugin package does not name its entry class, the class cannot be loaded, does not implement PluginInterface or needs constructor arguments, or two packages name the same class.
**Since** 1.0.0

