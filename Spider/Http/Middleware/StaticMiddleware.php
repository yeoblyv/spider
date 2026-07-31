<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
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

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (strtoupper($request->getMethod()) === 'GET') {
            $response = $this->static->serve($this->paths->getBasePath('public'), $request);
            if ($response !== null) {
                return $response;
            }
        }
        return $handler->handle($request);
    }
}
