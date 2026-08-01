<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Container\AutowiringCache;

final class ContainerClearCommand implements CommandInterface
{
    public function __construct(private readonly AutowiringCache $cache)
    {
    }

    public function name(): string
    {
        return 'container:clear';
    }

    public function description(): string
    {
        return 'Remove the cached autowiring recipes.';
    }

    public function handle(Input $input, Output $output): int
    {
        $this->cache->clear();
        $output->info('Container cache cleared.');

        return 0;
    }
}
