<?php

declare(strict_types=1);

namespace Spider\Plugin;

use Spider\Container\ContainerInterface;

/**
 * The entry class of a plugin: an installed Composer package of type
 * `spider-plugin` that names this class in `extra.spider.plugin` of its
 * composer.json.
 *
 * The application calls register() on every plugin first, then boot() on
 * every plugin, both in package-name order. A plugin's boot() can therefore
 * use a service that any other plugin bound in register(), whatever the
 * order of the two packages.
 *
 * The class is instantiated without arguments, so its constructor must have
 * no required parameters and should do nothing else.
 *
 * @since 1.0.0
 */
interface PluginInterface
{
    /**
     * Bind the plugin's services. Only call set(), tag() and whenFor() here:
     * resolving a service may build it before another plugin or the
     * application has bound what it depends on. The application binds its
     * own services after every plugin has registered, so an application
     * binding for the same id replaces the plugin's.
     */
    public function register(ContainerInterface $container): void;

    /**
     * Use the complete container: add routes, event listeners and similar.
     * Runs once, after every plugin has registered and the application has
     * bound its services. Bind services in register() instead: set() on an
     * id that was already resolved affects only later lookups.
     */
    public function boot(ContainerInterface $container): void;
}
