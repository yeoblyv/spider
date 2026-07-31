<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Http\StaticFileServer;
use Spider\Path\PathProvider;

final class StaticMiddleware implements MiddlewareInterface
{
    private StaticFileServer $static;
    private PathProvider $paths;

    public function __construct(StaticFileServer $static, PathProvider $paths)
    {
        $this->static = $static;
        $this->paths = $paths;
    }

    public function handle(RequestInterface $req, ResponseInterface $res, callable $next): ResponseInterface
    {
        $method = strtoupper($req->getMethod());
        if ($method === 'GET') {
            $served = $this->static->serve($this->paths->getBasePath('public'), $req->getPath(), $res);
            if ($served) {
                return $res;
            }
        }
        return $next($req, $res);
    }
}
