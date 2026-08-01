<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Container\AutowiringCache;
use Spider\Container\Container;
use Spider\Routing\HandlerType;
use Spider\Routing\RouteCollection;

/** Warms the recipe map {@see Container::warmRecipesFor()} needs — every CONTROLLER route's class, and everything each one transitively autowires. */
final class ContainerCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly Container $container,
        private readonly RouteCollection $routes,
        private readonly AutowiringCache $cache,
    ) {
    }

    public function name(): string
    {
        return 'container:cache';
    }

    public function description(): string
    {
        return 'Cache autowiring reflection metadata for every controller reachable from the route table.';
    }

    public function handle(Input $input, Output $output): int
    {
        $seeds = [];
        foreach ($this->routes->all() as $route) {
            if ($route->getHandlerType() !== HandlerType::CONTROLLER) {
                continue;
            }

            [$class] = explode('@', $route->getTarget(), 2);
            $seeds[] = $class;
        }

        $recipes = $this->container->warmRecipesFor($seeds);
        $this->cache->store($recipes);

        $output->info(sprintf('Cached autowiring recipes for %d class(es).', count($recipes)));

        return 0;
    }
}
