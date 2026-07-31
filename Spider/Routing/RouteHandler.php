<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Terminal PSR-15 handler that dispatches a single, already-matched route. */
final class RouteHandler implements RequestHandlerInterface
{
    private DispatcherInterface $dispatcher;
    private Route $route;

    public function __construct(DispatcherInterface $dispatcher, Route $route)
    {
        $this->dispatcher = $dispatcher;
        $this->route = $route;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->dispatcher->dispatch($this->route, $request);
    }
}
