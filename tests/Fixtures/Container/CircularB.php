<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class CircularB
{
    public function __construct(public readonly CircularA $a)
    {
    }
}
