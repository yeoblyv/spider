<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin\FixturePackage;

use Spider\Container\ContainerInterface;
use Spider\Http\HttpMethod;
use Spider\Plugin\PluginInterface;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;

/**
 * Binds a service in register() and adds GET /fixture-plugin in boot(),
 * whose controller depends on that service. The skeleton check installs
 * this package with Composer and requests the route with a cold and a warm
 * route cache.
 */
final class FixturePlugin implements PluginInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->set(FixtureStatus::class, static fn (): FixtureStatus => new FixtureStatus('ok'));
    }

    public function boot(ContainerInterface $container): void
    {
        /** @var RouteCollection $routes */
        $routes = $container->get(RouteCollection::class);
        $routes->add(Route::controller(HttpMethod::GET, '/fixture-plugin', FixtureController::class, 'index'));
    }
}
