<?php

namespace Spider\Routing;

/**
 * Ordered collection of routes.
 */
class RouteCollection
{
    private $routes = array();

    public function add(Route $route)
    {
        $this->routes[] = $route;
    }

    /**
     * @return Route[]
     */
    public function all()
    {
        return $this->routes;
    }
}
