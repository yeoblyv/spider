<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

/** Autowiring fixture: an unresolvable-by-type parameter falls back to its default. */
final class WithDefaultValue
{
    public function __construct(public readonly string $label = 'default')
    {
    }
}
