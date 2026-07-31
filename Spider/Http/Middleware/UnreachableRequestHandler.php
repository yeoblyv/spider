<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Terminal fallback for the top-level middleware queue.
 *
 * RoutingMiddleware is always the last entry and never delegates further —
 * it either dispatches a matched route or throws, caught by ErrorMiddleware —
 * so this is only ever reached if the pipeline itself is misconfigured with
 * no routing step. Fails closed rather than returning an empty 200.
 */
final class UnreachableRequestHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Middleware queue exhausted without producing a response.');
    }
}
