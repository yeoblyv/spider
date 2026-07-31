<?php

namespace Spider\Routing;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;

interface DispatcherInterface
{
    /**
     * Invoke the handler for a matched route.
     */
    public function dispatch(Route $route, RequestInterface $request, ResponseInterface $response): void;
}
