<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\MethodNotAllowedHttpException;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Routing\Dispatcher;
use Spider\Routing\RouteHandler;
use Spider\Routing\Router;

/**
 * Matches the request against the route table and dispatches it.
 *
 * A matched route's own middleware (see {@see \Spider\Routing\Route::middleware()})
 * runs around the dispatch through a nested {@see MiddlewareQueue}. This
 * middleware is terminal for the routing concern: on a match it returns the
 * dispatched response directly rather than delegating to $handler.
 */
final class RoutingMiddleware implements MiddlewareInterface
{
    private Router $router;
    private Dispatcher $dispatcher;

    public function __construct(Router $router, Dispatcher $dispatcher)
    {
        $this->router = $router;
        $this->dispatcher = $dispatcher;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        $path   = rtrim($request->getUri()->getPath(), '/') ?: '/';

        $route = $this->router->match($method, $path);
        if ($route === null) {
            $allowed = $this->router->getAllowedMethods($path);
            if ($allowed) {
                throw new MethodNotAllowedHttpException($allowed);
            }
            throw new NotFoundHttpException();
        }

        $request = $request->withAttribute('route.params', $route->getParams());

        $queue = new MiddlewareQueue($route->getMiddleware(), new RouteHandler($this->dispatcher, $route));
        return $queue->handle($request);
    }
}
