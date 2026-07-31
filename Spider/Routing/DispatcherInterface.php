<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

interface DispatcherInterface
{
    /** Invoke the handler for a matched route and return the response it produces. */
    public function dispatch(Route $route, ServerRequestInterface $request): ResponseInterface;
}
