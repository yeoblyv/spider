<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 request handler that runs a fixed queue of middleware in order,
 * falling through to $fallback once the queue is exhausted.
 *
 * Each handle() call advances by cloning itself with the next index rather
 * than mutating shared state, so the same queue instance can safely handle
 * more than one request (relevant for a route's own middleware, which is
 * built once and may be reused across requests within a worker runtime).
 */
final class MiddlewareQueue implements RequestHandlerInterface
{
    /** @var MiddlewareInterface[] */
    private readonly array $queue;

    /** @param MiddlewareInterface[] $queue */
    public function __construct(
        array $queue,
        private readonly RequestHandlerInterface $fallback,
        private readonly int $index = 0,
    ) {
        $this->queue = array_values($queue);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!isset($this->queue[$this->index])) {
            return $this->fallback->handle($request);
        }

        $next = new self($this->queue, $this->fallback, $this->index + 1);
        return $this->queue[$this->index]->process($request, $next);
    }
}
