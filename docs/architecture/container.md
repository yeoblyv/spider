---
id: architecture.container
title: Container
slug: /architecture/container
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Container**

# Container

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![psr](https://img.shields.io/badge/psr-11-2ea44f)

`Spider\Container\Container` is a PSR-11 dependency container: explicit bindings via `set()`, constructor autowiring for anything not explicitly bound, tagged service groups, and per-consumer contextual bindings [R1]. There is no separate "service provider" concept: the application's `bootstrap.php`, which builds and returns the container, defines the application's bindings, and installed plugins add theirs in `register()` before it (see the [plugin tutorial](../extending/plugin-tutorial.md)).

## On this page

- [Overview](#overview)
- [Lifecycle & scope](#lifecycle--scope)
- [Autowiring and the recipe cache](#autowiring-and-the-recipe-cache)
- [Contextual bindings](#contextual-bindings)
- [API](#api)
- [See also](#see-also)
- [References](#references)

---

## Overview

```php title="bootstrap.php"
$di->set(RateLimiterInterface::class, fn ($c) => new DatabaseRateLimiter(
    $c->get(DatabaseInterface::class),
    $c->get(ClockInterface::class)
));
```

`set(string $id, callable $factory, bool $shared = true)` registers a factory closure; `get(string $id)` invokes it (passing the container itself, for the factory to pull its own dependencies) and, when `$shared` is true (the default), memoizes the result so a later `get()` for the same `$id` returns the same instance. Anything requested via `get()` that has no registered factory but is an instantiable class is autowired instead — reflecting its constructor and resolving each typed parameter recursively.

## Lifecycle & scope

A `Container` never shares state across requests by itself: PHP-FPM's shared-nothing execution model (ADR-0001) means a fresh `Container` is built once per request, when `Public/index.php` or `bin/spider` requires the application's `bootstrap.php` (which returns it), and discarded at the end of it. "Shared" (the `$shared` flag, true by default) therefore means *shared for the lifetime of one request*, not a process-wide singleton — there is no cross-request cache to invalidate, and no risk of one request's resolved instance leaking into another's.

## Autowiring and the recipe cache

Autowiring reflects a class's constructor once and memoizes the result as a "recipe" — each parameter's type, nullability, and default — so repeated `get()` calls for the same class skip reflection entirely after the first. `Container::warmRecipesFor(array $seedClasses)` walks a seed list (an application's controllers, typically) and everything they transitively depend on, producing the full recipe map `container:cache` persists via `Spider\Container\AutowiringCache`; a `Container` constructed with that precompiled map (`new Container($autowiringCache->load())`) skips reflection for every class it covers, for the duration of the request.

## Contextual bindings

`whenFor(string $consumerId, string $dependencyId, callable $factory)` overrides what a *specific* consumer receives for a dependency, without changing the global binding every other consumer still autowires normally:

```php
$di->whenFor(ReportGenerator::class, FilesystemInterface::class, fn ($c) => new LocalFilesystem('/var/reports'));
```

`tag(string $tag, string $id)`/`tagged(string $tag): array` group several service IDs under one name and resolve them all at once — for a plugin/handler registry where the exact list of implementations isn't known until several bindings have registered themselves.

## API

- [`Container::set()`](../api/container.md#container-set)
- [`Container::get()`](../api/container.md#container-get)
- [`Container::has()`](../api/container.md#container-has)
- [`Container::tag()`](../api/container.md#container-tag) / [`Container::tagged()`](../api/container.md#container-tagged)
- [`Container::whenFor()`](../api/container.md#container-whenfor)
- [`Container::warmRecipesFor()`](../api/container.md#container-warmrecipesfor)

## See also

- [Kernel](./kernel.md)
- [Routing](./routing.md)

## References

- [R1]: ./kernel.md#overview "Kernel — Overview"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
