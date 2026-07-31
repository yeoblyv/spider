<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

/** Autowiring fixture: a scalar parameter with no default — must fail with a clear error. */
final class Unresolvable
{
    public function __construct(public readonly int $count)
    {
    }
}
