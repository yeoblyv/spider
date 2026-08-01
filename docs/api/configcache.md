---
id: api.configcache
title: ConfigCache
slug: /api/configcache
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ConfigCache**

# ConfigCache

*Class* · `Spider\Config\ConfigCache`

Caches merged configuration data so production doesn't re-parse and
re-merge config files on every request (roadmap §1). Transparent by
convention, not automatic: an application checks {@see has()} at boot and
falls back to building a fresh FileConfig when no cache is warm — nothing
here re-parses files itself. Staleness is the developer's responsibility,
managed via the `config:cache`/`config:clear` console commands.

## Methods

### `__construct(Psr\SimpleCache\CacheInterface $cache): mixed` {#configcache-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$cache` | `Psr\SimpleCache\CacheInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(): bool` {#configcache-has}

**Returns** `bool`
**Since** 1.0.0

### `store(array $settings): void` {#configcache-store}

| Parameter | Type | Description |
|---|---|---|
| `$settings` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `load(): Spider\Config\ArrayConfig` {#configcache-load}

**Returns** `Spider\Config\ArrayConfig`
**Since** 1.0.0

### `clear(): void` {#configcache-clear}

**Returns** `void`
**Since** 1.0.0

