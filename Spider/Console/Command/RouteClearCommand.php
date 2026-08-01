<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Routing\RouteCache;

final class RouteClearCommand implements CommandInterface
{
    public function __construct(private readonly RouteCache $cache)
    {
    }

    public function name(): string
    {
        return 'route:clear';
    }

    public function description(): string
    {
        return 'Remove the cached route table.';
    }

    public function handle(Input $input, Output $output): int
    {
        $this->cache->clear();
        $output->info('Route cache cleared.');

        return 0;
    }
}
