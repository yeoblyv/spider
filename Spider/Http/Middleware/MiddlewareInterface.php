<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;

interface MiddlewareInterface
{
    /**
     * Handle the request, either completing the response or delegating to $next.
     *
     * @param callable $next function(RequestInterface, ResponseInterface): ResponseInterface
     */
    public function handle(RequestInterface $request, ResponseInterface $response, callable $next): ResponseInterface;
}
