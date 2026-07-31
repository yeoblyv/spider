<?php

namespace Spider\Routing;

interface RouterInterface
{
    /**
     * @return Route|null The matching route, or null if none matches.
     */
    public function match($method, $path);
}
