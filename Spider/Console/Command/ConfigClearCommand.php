<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Config\ConfigCache;
use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;

final class ConfigClearCommand implements CommandInterface
{
    public function __construct(private readonly ConfigCache $cache)
    {
    }

    public function name(): string
    {
        return 'config:clear';
    }

    public function description(): string
    {
        return 'Remove the cached configuration data.';
    }

    public function handle(Input $input, Output $output): int
    {
        $this->cache->clear();
        $output->info('Config cache cleared.');

        return 0;
    }
}
