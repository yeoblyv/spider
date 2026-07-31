<?php

declare(strict_types=1);

namespace Spider\Routing;

interface RouterInterface
{
    /** The matching route, or null if none matches. */
    public function match(string $method, string $path): ?Route;
}
