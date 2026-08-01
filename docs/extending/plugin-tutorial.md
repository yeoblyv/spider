---
id: extending.plugin-tutorial
title: Plugin Authoring Tutorial
slug: /extending/plugin-tutorial
category: Extending
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Extending](./README.md) / **Plugin Authoring Tutorial**

# Plugin Authoring Tutorial

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.2-777bb4)

> **Note.** This page documents Spider's planned plugin contract, specified in full in the [plugin architecture RFC](../plugin-architecture.md) [R1]. `Spider\Plugin\PluginInterface` and the discovery/`PluginManager` layer it describes are not implemented yet — the shape below is the target API, not something you can `composer require` today. `Spider\Container\ContainerInterface`, the piece the contract is built on, already exists and works.

## On this page

- [Overview](#overview)
- [The plugin contract](#the-plugin-contract)
- [Registering services and routes](#registering-services-and-routes)
- [Distributing a plugin](#distributing-a-plugin)
- [See also](#see-also)
- [References](#references)

---

## Overview

A plugin hooks into the application through exactly two lifecycle phases: `register()`, where it may only bind factories into the container (nothing may be resolved yet — other plugins may not have registered), and `boot()`, run once every plugin has registered, where it does everything else: adding routes, middleware, event listeners, CLI commands.

## The plugin contract

```php
namespace Spider\Plugin;

use Spider\Container\ContainerInterface;

interface PluginInterface
{
    public function register(ContainerInterface $c): void;

    public function boot(ContainerInterface $c): void;
}
```

The contract deliberately mirrors Laravel's `register()`/`boot()` split — adapting an existing service provider is close to mechanical. A plugin's discovery metadata (name, version, its entry class, load-order dependencies via `requires`) lives in a separate `PluginManifest` value object so it can be read without loading the plugin's code at all.

## Registering services and routes

```php title="src/BlogPlugin.php"
namespace Acme\Blog;

use Spider\Container\ContainerInterface;
use Spider\Http\HttpMethod;
use Spider\Plugin\PluginInterface;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;

final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        $c->set(PostRepository::class, fn ($c) => new PostRepository($c->get(DatabaseInterface::class)));
    }

    public function boot(ContainerInterface $c): void
    {
        $c->get(RouteCollection::class)->add(
            Route::controller(HttpMethod::GET, '/blog', BlogController::class, 'index')
        );
    }
}
```

## Distributing a plugin

A plugin is an ordinary Composer package with `"type": "spider-plugin"` — the type `ComposerDiscovery` scans for — plus a dependency on the framework itself so version constraints are enforced normally:

```json title="composer.json"
{
    "name": "acme/blog",
    "type": "spider-plugin",
    "require": {
        "php": ">=8.2",
        "spider/framework": "^1.0"
    },
    "autoload": {
        "psr-4": {
            "Acme\\Blog\\": "src/"
        }
    }
}
```

Once published, installing it is a single command — no manual registration step, since `ComposerDiscovery` finds every installed `spider-plugin` package automatically:

```bash
composer require acme/blog
```

A ready-to-copy starting point with this exact layout lives at [`skeleton/spider-plugin/`](https://github.com/yeoblyv/spider/tree/main/skeleton/spider-plugin) in the framework repository.

## See also

- [Kernel](../architecture/kernel.md)
- [Container](../architecture/container.md)

## References

- [R1]: ../plugin-architecture.md#2-целевая-архитектура-to-be "Plugin Architecture RFC — Target architecture"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
