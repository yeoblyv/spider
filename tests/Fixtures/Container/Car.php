<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

/** Autowiring fixture: a single constructor dependency by interface. */
final class Car
{
    public function __construct(public readonly EngineInterface $engine)
    {
    }
}
