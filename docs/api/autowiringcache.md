---
id: api.autowiringcache
title: AutowiringCache
slug: /api/autowiringcache
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AutowiringCache**

# AutowiringCache

*Class* · `Spider\Container\AutowiringCache`

Persists the recipe map {@see Container::warmRecipesFor()} computes, so a
later request's Container can be constructed with it and skip reflection
entirely for every class it covers (roadmap §1's "compiled container").
Transparent by convention, not automatic — an application checks
{@see has()} at boot and constructs a plain `new Container()` when no
cache is warm. Managed via the `container:cache`/`container:clear`
console commands.

## Methods

### `__construct(Psr\SimpleCache\CacheInterface $cache): mixed` {#autowiringcache-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$cache` | `Psr\SimpleCache\CacheInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(): bool` {#autowiringcache-has}

**Returns** `bool`
**Since** 1.0.0

### `store(array $recipes): void` {#autowiringcache-store}

| Parameter | Type | Description |
|---|---|---|
| `$recipes` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `load(): array` {#autowiringcache-load}

**Returns** `array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>>`
**Since** 1.0.0

### `clear(): void` {#autowiringcache-clear}

**Returns** `void`
**Since** 1.0.0

