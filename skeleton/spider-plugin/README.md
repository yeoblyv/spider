# Spider plugin skeleton

A starting point for a Spider plugin: a Composer package of type
`spider-plugin` whose entry class implements `Spider\Plugin\PluginInterface`.
The [plugin tutorial](../../docs/extending/plugin-tutorial.md) walks through
the contract in detail.

## Using this skeleton

1. Copy this directory out of the framework repository, to its own project.
2. Rename `vendor/plugin-name` in `composer.json` to your real package name.
3. Rename the `Vendor\PluginName` namespace and the `ExamplePlugin` class, in
   `src/ExamplePlugin.php`, in the `autoload` section of `composer.json` and
   in `extra.spider.plugin`.
4. Run `composer install`.

## How an application finds the plugin

`composer.json` carries everything the application needs:

```json
{
    "type": "spider-plugin",
    "require": {
        "yeoblyv/spider": "^1.0"
    },
    "extra": {
        "spider": {
            "plugin": "Vendor\\PluginName\\ExamplePlugin"
        }
    }
}
```

- `type` must be `spider-plugin`; the application looks only at installed
  packages of that type.
- `extra.spider.plugin` is the fully qualified name of the entry class. The
  class must implement `Spider\Plugin\PluginInterface` and have a
  constructor without required parameters.

An application built from the Spider skeleton loads the plugin as soon as it
is installed:

```bash
composer require vendor/plugin-name
```

Remove the package to disable the plugin.

## Lifecycle

On every HTTP request and every console command the application:

1. calls `register()` on every installed plugin, in package-name order, where
   a plugin only binds services into the container;
2. binds its own services, which replace a plugin binding for the same id;
3. calls `boot()` on every plugin, in the same order, where a plugin adds
   routes and event listeners and may use any service, including those other
   plugins registered.

Routes a plugin adds in `boot()` are included in `php bin/spider route:cache`.
To be cacheable, a route needs a controller, file or redirect handler (not a
callback), and its middleware must be `Spider\Routing\MiddlewareReference`
services.

## Structure

```text
your-plugin/
|-- composer.json   # "type": "spider-plugin" and extra.spider.plugin
|-- src/
|   `-- ExamplePlugin.php
`-- README.md
```
