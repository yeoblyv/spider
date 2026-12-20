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
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)
![psr](https://img.shields.io/badge/PSR-14-5b4fe0)

A Spider plugin is a Composer package of type `spider-plugin` whose entry class implements `Spider\Plugin\PluginInterface`. An application built from the Spider skeleton finds every installed plugin package, calls `register()` on each to bind services, binds its own services, and then calls `boot()` on each to add routes and event listeners. This page builds a plugin step by step and states the rules a plugin runs under.

## On this page

- [Overview](#overview)
- [The package](#the-package)
- [The plugin contract](#the-plugin-contract)
- [Registering services and routes](#registering-services-and-routes)
- [Listening to events](#listening-to-events)
- [Installing and removing a plugin](#installing-and-removing-a-plugin)
- [Trust and lifecycle](#trust-and-lifecycle)
- [Testing a plugin](#testing-a-plugin)
- [Not yet available](#not-yet-available)
- [See also](#see-also)
- [References](#references)

---

## Overview

The plugin system has four parts, all in the framework package:

| Class | Role |
|---|---|
| [`Spider\Plugin\PluginInterface`](../api/plugininterface.md) | The contract a plugin's entry class implements: `register()` and `boot()` |
| [`Spider\Plugin\ComposerPluginDiscovery`](../api/composerplugindiscovery.md) | Finds the installed `spider-plugin` packages in `vendor/composer/installed.php` and instantiates their entry classes |
| [`Spider\Plugin\PluginManager`](../api/pluginmanager.md) | Runs `register()` on every plugin, then `boot()` on every plugin |
| [`Spider\Event\EventDispatcher`](../api/eventdispatcher.md) and [`Spider\Event\ListenerProvider`](../api/listenerprovider.md) | PSR-14 event dispatching for plugins and application code |

The skeleton's `bootstrap.php` wires them together, so an application created from it needs no setup [R1].

## The package

A plugin is an ordinary Composer package. Three keys in its `composer.json` matter to Spider: `type` must be `spider-plugin`, `require` names the framework, and `extra.spider.plugin` is the fully qualified name of the entry class.

```json title="composer.json"
{
    "name": "acme/blog",
    "type": "spider-plugin",
    "require": {
        "php": ">=8.3",
        "yeoblyv/spider": "^1.0"
    },
    "autoload": {
        "psr-4": {
            "Acme\\Blog\\": "src/"
        }
    },
    "extra": {
        "spider": {
            "plugin": "Acme\\Blog\\BlogPlugin"
        }
    }
}
```

A ready-to-copy package with this layout lives at [`skeleton/spider-plugin/`](https://github.com/yeoblyv/spider/tree/main/skeleton/spider-plugin) in the framework repository.

## The plugin contract

```php
namespace Spider\Plugin;

use Spider\Container\ContainerInterface;

interface PluginInterface
{
    public function register(ContainerInterface $container): void;

    public function boot(ContainerInterface $container): void;
}
```

`Spider\Container\ContainerInterface` is PSR-11 plus `set()`, `tag()`, `tagged()` and `whenFor()` [R2]. The entry class is created with `new $class()`, so its constructor must not have required parameters.

- `register()` binds services and does nothing else. Do not resolve services here: another plugin, or the application, may not have bound what they depend on yet.
- `boot()` runs once every plugin has registered and the application has bound its own services. Resolve whatever you need and add routes and listeners.

## Registering services and routes

```php title="src/BlogPlugin.php"
namespace Acme\Blog;

use Spider\Container\ContainerInterface;
use Spider\Database\DatabaseInterface;
use Spider\Http\HttpMethod;
use Spider\Plugin\PluginInterface;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;

final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->set(PostRepository::class, fn ($c) => new PostRepository($c->get(DatabaseInterface::class)));
    }

    public function boot(ContainerInterface $container): void
    {
        $container->get(RouteCollection::class)->add(
            Route::controller(HttpMethod::GET, '/blog', BlogController::class, 'index')
        );
    }
}
```

`RouteCollection::class` is the application's live route table. `BlogController` is built through the container, so its constructor can ask for `PostRepository`. Routes added in `boot()` are part of the table that `php bin/spider route:cache` stores, as long as they are cacheable [R3]: use a controller, file or redirect handler rather than a callback, and attach middleware as `Spider\Routing\MiddlewareReference` services.

## Listening to events

The skeleton binds a shared `Spider\Event\ListenerProvider` and a PSR-14 `EventDispatcherInterface` that reads from it. Add listeners in `boot()`:

```php
use Psr\EventDispatcher\EventDispatcherInterface;
use Spider\Event\ListenerProvider;

public function boot(ContainerInterface $container): void
{
    $container->get(ListenerProvider::class)->listen(
        UserRegistered::class,
        fn (UserRegistered $event) => $container->get(WelcomeMailer::class)->send($event->user),
        priority: 10,
    );
}

// Elsewhere, in application or plugin code:
$container->get(EventDispatcherInterface::class)->dispatch(new UserRegistered($user));
```

- A listener receives every event that is an instance of the class or interface it listens to, so a listener for a parent class or an interface also receives subclass events.
- Listeners run by priority, highest first; equal priorities run in registration order.
- An event that implements `Psr\EventDispatcher\StoppableEventInterface` is checked before every listener, and dispatching stops as soon as `isPropagationStopped()` returns true.
- A listener's exception reaches the code that dispatched the event unchanged, and later listeners do not run.
- Resolve a listener's services inside the closure, as above, so they are built only when the event arrives.

Spider 1.0 dispatches no events of its own. Events are for plugins and applications to define and dispatch.

## Installing and removing a plugin

```bash
composer require acme/blog     # the plugin is active on the next request
composer remove acme/blog      # the plugin is gone on the next request
```

There is no registration step and no list to edit: the application reads Composer's own record of installed packages, `vendor/composer/installed.php`, which needs Composer 2.1 or later. A plugin that only appears in `require-dev` is not installed by `composer install --no-dev`, so it does not run in production.

## Trust and lifecycle

**A plugin is trusted code.** Installing a `spider-plugin` package runs its code on every HTTP request and every console command, with full access to the container: configuration, keys, the database, the session and every other service. Review a plugin like any other dependency before you install it, pin its version, and keep `composer audit` in your checks. To disable a plugin, remove the package; 1.0 has no switch that keeps a plugin installed but inactive.

**Order.** Every request and every console command boots the application in the same order:

1. `register()` on every plugin, in package-name order;
2. the application's own bindings in `bootstrap.php`; a binding for an id a plugin also bound replaces the plugin's;
3. `boot()` on every plugin, in package-name order.

Package-name order is plain byte order of the package names (`acme/blog` before `acme/shop` before `zeta/seo`), whatever order Composer lists them in. Because every plugin registers before any plugin boots, a plugin's `boot()` can use a service that a plugin later in the order registered.

**Bindings belong in `register()`.** `set()` on an id that was already resolved affects only later lookups; objects that already hold the old instance keep it.

**Failures stop the application.** If an installed plugin package does not name an entry class, the class cannot be loaded, it does not implement `PluginInterface`, its constructor has required parameters, or two packages name the same class, the application refuses to start with a `Spider\Plugin\PluginException` that names the package. An exception thrown by a plugin's `register()` or `boot()` also stops the application.

**Cost.** Discovery reads `vendor/composer/installed.php` and the `composer.json` of each plugin on every request and writes nothing. Nothing is written into `vendor/` [R4].

## Testing a plugin

A plugin needs no application to test. Run both phases against a fresh container, then assert on what it bound and added:

```php
use Spider\Container\Container;
use Spider\Plugin\PluginManager;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;

$container = new Container();
$container->set(RouteCollection::class, fn () => new RouteCollection());

$plugins = new PluginManager([new BlogPlugin()]);
$plugins->register($container);
$plugins->boot($container);

$match = (new Router($container->get(RouteCollection::class)))->match('GET', '/blog');
// $match?->getRoute() is the plugin route; $match?->getParams() holds this request's values.
```

## Not yet available

These parts of the [plugin architecture RFC](../plugin-architecture.md) are planned for 1.x and are not available in 1.0: console commands and database migrations contributed by plugins, Laravel service provider and Symfony bundle adapters, an explicit plugin list in configuration, drop-in plugins outside Composer, load-order dependencies between plugins, a compiled discovery manifest, and framework lifecycle events such as "request received" or "response sent".

## See also

- [Extending](./README.md)
- [Container](../architecture/container.md)
- [Routing](../architecture/routing.md)
- [Plugin System Architecture (RFC)](../plugin-architecture.md)

## References

- [R1]: ../adr/0006-extension-contract.md "ADR-0006: Extension contract"
- [R2]: ../architecture/container.md "Container"
- [R3]: ../architecture/routing.md#route-caching "Routing: route caching"
- [R4]: ../adr/0004-package-boundary.md "ADR-0004: Package boundary"

## Changelog

- `1.0.0` - Initial version.

[Changelog]: ../../CHANGELOG.md
