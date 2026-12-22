<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\MethodNotAllowedHttpException;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;
use Spider\Routing\DispatcherInterface;
use Spider\Routing\RouteHandler;
use Spider\Routing\RouterInterface;

/**
 * Matches the request against the route table and dispatches it.
 *
 * A matched route's own middleware (see {@see \Spider\Routing\Route::withMiddleware()})
 * runs around the dispatch through a nested {@see MiddlewareQueue}. This
 * middleware is terminal for the routing concern: on a match it returns the
 * dispatched response directly rather than delegating to $handler.
 *
 * A HEAD request runs the HEAD route, or the GET route when there is none,
 * and gets that route's status and headers with an empty body. An OPTIONS
 * request on a routed path without an OPTIONS route gets 204 and an Allow
 * header listing the path's methods.
 */
final class RoutingMiddleware implements MiddlewareInterface
{
    private RouterInterface $router;
    private DispatcherInterface $dispatcher;

    public function __construct(RouterInterface $router, DispatcherInterface $dispatcher)
    {
        $this->router = $router;
        $this->dispatcher = $dispatcher;
    }

    /**
     * @throws NotFoundHttpException When no route matches the path.
     * @throws MethodNotAllowedHttpException When routes match the path but none allows the method.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        $path   = rtrim($request->getUri()->getPath(), '/') ?: '/';

        $match = $this->router->match($method, $path);
        if ($match === null) {
            $allowed = $this->router->getAllowedMethods($path);
            if ($allowed === []) {
                throw new NotFoundHttpException();
            }
            if ($method === 'OPTIONS') {
                return (new Response(204))->withHeader('Allow', implode(', ', $allowed));
            }
            throw new MethodNotAllowedHttpException($allowed);
        }

        $request = $request->withAttribute('route.params', $match->getParams());

        $queue = new MiddlewareQueue($match->getRoute()->getMiddleware(), new RouteHandler($this->dispatcher, $match));
        $response = $queue->handle($request);

        return $method === 'HEAD' ? $response->withBody(Stream::fromString('')) : $response;
    }
}
