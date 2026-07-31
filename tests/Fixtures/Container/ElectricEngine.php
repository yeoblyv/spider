<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class ElectricEngine implements EngineInterface
{
    public function describe(): string
    {
        return 'Electric';
    }
}
