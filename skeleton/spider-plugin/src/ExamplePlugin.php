<?php

declare(strict_types=1);

namespace Vendor\PluginName;

use Spider\Container\ContainerInterface;
use Spider\Plugin\PluginInterface;

/**
 * The plugin's entry class, named in extra.spider.plugin of composer.json.
 * Rename it, its namespace and vendor/plugin-name in composer.json to start
 * a real plugin; see ../README.md.
 */
final class ExamplePlugin implements PluginInterface
{
    /**
     * Bind services only, for example:
     *
     *     $container->set(GreetingService::class, fn ($c) => new GreetingService($c->get(LoggerInterface::class)));
     *
     * The application registers every plugin before it binds its own
     * services, and its bindings replace a plugin's for the same id.
     */
    public function register(ContainerInterface $container): void
    {
    }

    /**
     * Runs after every plugin has registered and the application has bound
     * its services. Add routes and event listeners here, for example:
     *
     *     $container->get(RouteCollection::class)->add(
     *         Route::controller(HttpMethod::GET, '/greeting', GreetingController::class, 'show'),
     *     );
     *     $container->get(ListenerProvider::class)->listen(UserRegistered::class, fn (UserRegistered $event) => ...);
     */
    public function boot(ContainerInterface $container): void
    {
    }
}
