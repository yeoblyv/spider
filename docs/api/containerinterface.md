---
id: api.containerinterface
title: ContainerInterface
slug: /api/containerinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ContainerInterface**

# ContainerInterface

*Interface* · `Spider\Container\ContainerInterface`

Spider's own container contract: PSR-11 plus the extensions the framework
and its plugins need — tagged services and contextual bindings.

## Methods

### `set(string $id, callable $factory, bool $shared): void` {#containerinterface-set}

Register a service factory. When $shared is true the instance is a singleton, built once on first access and reused after.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |
| `$factory` | `callable` |  |
| `$shared` | `bool` |  |

**Returns** `void`
**Since** 1.0.0

### `get(string $id): mixed` {#containerinterface-get}

Resolve a service, constructing it lazily on first access. A service without a registered factory is autowired when $id names an instantiable class: constructor parameters are resolved recursively by type, falling back to a parameter's default value or null when its type is nullable.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `mixed`
**Throws** `\Psr\Container\NotFoundExceptionInterface` — When $id is not registered and cannot be autowired.
**Throws** `\Psr\Container\ContainerExceptionInterface` — On any other resolution failure.
**Since** 1.0.0

### `has(string $id): bool` {#containerinterface-has}

Whether $id is registered, or can be resolved by autowiring.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `tag(string $tag, string $id): void` {#containerinterface-tag}

Register $id under $tag, so it can be resolved as part of a group (event listeners, middleware, CLI commands, ...) via {@see tagged()}.

| Parameter | Type | Description |
|---|---|---|
| `$tag` | `string` |  |
| `$id` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `tagged(string $tag): array` {#containerinterface-tagged}

Resolve every service registered under $tag, in registration order.

| Parameter | Type | Description |
|---|---|---|
| `$tag` | `string` |  |

**Returns** `mixed[]`
**Since** 1.0.0

### `whenFor(string $consumerId, string $dependencyId, callable $factory): void` {#containerinterface-whenfor}

Bind $dependencyId to $factory only when it is resolved as a constructor dependency of $consumerId during autowiring. Falls back to the global binding (or further autowiring) for every other consumer.

| Parameter | Type | Description |
|---|---|---|
| `$consumerId` | `string` |  |
| `$dependencyId` | `string` |  |
| `$factory` | `callable` |  |

**Returns** `void`
**Since** 1.0.0

