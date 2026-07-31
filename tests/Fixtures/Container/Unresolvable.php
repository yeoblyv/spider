<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

/** Autowiring fixture: no type hint, no default — must fail with a clear error. */
final class Unresolvable
{
    public function __construct($anything)
    {
    }
}
