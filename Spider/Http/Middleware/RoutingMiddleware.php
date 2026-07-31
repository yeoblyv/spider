<?php

namespace Spider\Http\Middleware;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Routing\Router;
use Spider\Routing\Dispatcher;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\Exception\MethodNotAllowedHttpException;

final class RoutingMiddleware implements MiddlewareInterface
{
    private Router $router;
    private Dispatcher $dispatcher;

    public function __construct(Router $router, Dispatcher $dispatcher)
    {
        $this->router = $router;
        $this->dispatcher = $dispatcher;
    }

    public function handle(RequestInterface $req, ResponseInterface $res, callable $next): ResponseInterface
    {
        $method = strtoupper($req->getMethod());
        $path   = rtrim($req->getPath(), '/') ?: '/';

        $route = $this->router->match($method, $path);
        if ($route) {
            $this->dispatcher->dispatch($route, $req, $res);
            return $res;
        }

        $allowed = method_exists($this->router, 'getAllowedMethods')
            ? (array)$this->router->getAllowedMethods($path)
            : [];

        if ($allowed) {
            throw new MethodNotAllowedHttpException($allowed);
        }

        throw new NotFoundHttpException();
    }
}
