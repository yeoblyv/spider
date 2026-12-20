<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Stream;
use Spider\Http\StaticFileServer;
use Spider\Path\PathProvider;

/**
 * Serves files from the public directory for GET and HEAD requests and passes
 * everything else on. A HEAD response carries the GET headers, Content-Length
 * included, with an empty body.
 */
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
        $method = strtoupper($request->getMethod());
        if ($method !== 'GET' && $method !== 'HEAD') {
            return $handler->handle($request);
        }

        $response = $this->static->serve($this->paths->getBasePath('public'), $request);
        if ($response === null) {
            return $handler->handle($request);
        }
        if ($method === 'GET') {
            return $response;
        }

        // Release the file handle now rather than whenever the response is dropped.
        $response->getBody()->close();

        return $response->withBody(Stream::fromString(''));
    }
}
