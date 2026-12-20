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
    private RouteMatch $match;

    public function __construct(DispatcherInterface $dispatcher, RouteMatch $match)
    {
        $this->dispatcher = $dispatcher;
        $this->match = $match;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->dispatcher->dispatch($this->match, $request);
    }
}
