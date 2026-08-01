<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Routing\RouteCache;
use Spider\Routing\RouteCollection;

final class RouteCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly RouteCollection $routes,
        private readonly RouteCache $cache,
    ) {
    }

    public function name(): string
    {
        return 'route:cache';
    }

    public function description(): string
    {
        return 'Cache the compiled route table.';
    }

    public function handle(Input $input, Output $output): int
    {
        try {
            $this->cache->store($this->routes);
        } catch (\RuntimeException $e) {
            $output->error($e->getMessage());

            return 1;
        }

        $output->info('Routes cached.');

        return 0;
    }
}
