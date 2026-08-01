---
id: api.container
title: Container
slug: /api/container
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Container**

# Container

*Class* · `Spider\Container\Container`

PSR-11 dependency container with autowiring, tagged services, and
contextual bindings.
No entry is ever shared implicitly across requests by the container
itself: each `Container` instance is created fresh per request (see
ADR-0001, docs/adr/0001-execution-model.md), so its singleton cache is
request-scoped, not process-scoped.

## Methods

### `__construct(array $precompiledRecipes): mixed` {#container-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$precompiledRecipes` | `array` | From {@see \Spider\Container\AutowiringCache::load()} — skips reflection entirely for every class it covers (roadmap §1's "compiled container"). |

**Returns** `mixed`
**Since** 1.0.0

### `set(string $id, callable $factory, bool $shared): void` {#container-set}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$factory` | `callable` |  |
| `$shared` | `bool` |  |

**Returns** `void`
**Since** 1.0.0

### `get(string $id): mixed` {#container-get}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `has(string $id): bool` {#container-has}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `tag(string $tag, string $id): void` {#container-tag}

| Parameter | Type | Description |
|---|---|---|
| `$tag` | `string` |  |
| `$id` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `tagged(string $tag): array` {#container-tagged}

| Parameter | Type | Description |
|---|---|---|
| `$tag` | `string` |  |

**Returns** `array`
**Since** 1.0.0

### `whenFor(string $consumerId, string $dependencyId, callable $factory): void` {#container-whenfor}

| Parameter | Type | Description |
|---|---|---|
| `$consumerId` | `string` |  |
| `$dependencyId` | `string` |  |
| `$factory` | `callable` |  |

**Returns** `void`
**Since** 1.0.0

### `warmRecipesFor(array $seedClasses): array` {#container-warmrecipesfor}

Reflects $seedClasses and everything they transitively autowire (a controller's constructor dependencies, those dependencies' own dependencies, and so on), for a console command to hand to {@see \Spider\Container\AutowiringCache::store()}. A class already bound to an explicit factory via set() is never autowired, so it's skipped here too — reflecting it would compute a recipe nothing uses.

| Parameter | Type | Description |
|---|---|---|
| `$seedClasses` | `array` |  |

**Returns** `array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>>`
**Since** 1.0.0

