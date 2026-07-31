<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class V8Engine implements EngineInterface
{
    public function describe(): string
    {
        return 'V8';
    }
}
