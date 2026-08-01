<?php

declare(strict_types=1);

namespace Vendor\PluginName;

use Spider\Container\ContainerInterface;

/**
 * Rename this class, its namespace, and vendor/plugin-name throughout
 * composer.json to start a real plugin — see ../README.md and
 * docs/extending/plugin-tutorial.md in the framework repository.
 *
 * TODO: `implements \Spider\Plugin\PluginInterface` once that contract
 * ships (docs/plugin-architecture.md) — this class already matches its
 * planned register()/boot() shape so no further change will be needed.
 */
final class ExamplePlugin
{
    /**
     * Register phase: bind factories into the container only. Nothing may
     * be resolved yet — other plugins may not have registered.
     */
    public function register(ContainerInterface $c): void
    {
        // $c->set(MyService::class, fn ($c) => new MyService($c->get(SomeDependency::class)));
    }

    /**
     * Boot phase: runs once every plugin has registered, so the container
     * is fully assembled. Add routes, middleware, event listeners, CLI
     * commands here.
     */
    public function boot(ContainerInterface $c): void
    {
        // $c->get(\Spider\Routing\RouteCollection::class)->add(
        //     \Spider\Routing\Route::controller(\Spider\Http\HttpMethod::GET, '/example', ExampleController::class, 'index')
        // );
    }
}
