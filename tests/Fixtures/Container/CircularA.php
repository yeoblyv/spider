<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class CircularA
{
    public function __construct(public readonly CircularB $b)
    {
    }
}
