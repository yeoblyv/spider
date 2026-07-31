<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

/** Autowiring fixture: an unbound nullable type resolves to null rather than failing. */
final class WithNullableDependency
{
    public function __construct(public readonly ?UnboundInterface $dependency)
    {
    }
}
