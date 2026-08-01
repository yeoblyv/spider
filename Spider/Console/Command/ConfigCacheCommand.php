<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Config\ConfigCache;
use Spider\Config\FileConfig;
use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;

final class ConfigCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly FileConfig $config,
        private readonly ConfigCache $cache,
    ) {
    }

    public function name(): string
    {
        return 'config:cache';
    }

    public function description(): string
    {
        return 'Cache merged configuration data.';
    }

    public function handle(Input $input, Output $output): int
    {
        $this->cache->store($this->config->all());
        $output->info('Config cached.');

        return 0;
    }
}
