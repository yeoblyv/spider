<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\ClientIp;
use Spider\Http\Exception\TooManyRequestsHttpException;
use Spider\Http\RateLimit\RateLimiterInterface;
use Spider\Security\Auth\Identity;
use Spider\Util\PathPattern;

/**
 * Per-identity (when {@see ApiAuthMiddleware} ran first and attached one) or
 * per-IP rate limiting, returning 429 + Retry-After over the limit
 * (docs/security-and-api-spec.md §I.8). Every response — allowed or not —
 * carries X-RateLimit-Limit/Remaining.
 *
 * $except exists for endpoints that must keep answering even when the API is
 * saturated — chiefly the liveness probe: an orchestrator that can't reach
 * it kills an otherwise-healthy process, and rate-limiting is exactly the
 * kind of transient condition liveness is supposed to be indifferent to.
 */
final class RateLimitMiddleware implements MiddlewareInterface
{
    /** @param string[] $except Path patterns exempt from rate limiting, e.g. "/api/v1/health". */
    public function __construct(
        private readonly RateLimiterInterface $limiter,
        private readonly int $limit = 60,
        private readonly int $windowSeconds = 60,
        private readonly array $except = [],
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = rtrim($request->getUri()->getPath(), '/') ?: '/';
        if (PathPattern::any($this->except, $path)) {
            return $handler->handle($request);
        }

        $decision = $this->limiter->hit($this->keyFor($request), $this->limit, $this->windowSeconds);

        if (!$decision->allowed) {
            throw new TooManyRequestsHttpException('Rate limit exceeded.', [
                'Retry-After' => (string)$decision->retryAfterSeconds,
                'X-RateLimit-Limit' => (string)$this->limit,
                'X-RateLimit-Remaining' => '0',
            ]);
        }

        return $handler->handle($request)
            ->withHeader('X-RateLimit-Limit', (string)$this->limit)
            ->withHeader('X-RateLimit-Remaining', (string)$decision->remaining);
    }

    private function keyFor(ServerRequestInterface $request): string
    {
        $identity = $request->getAttribute(ApiAuthMiddleware::IDENTITY_ATTRIBUTE);
        if ($identity instanceof Identity) {
            return 'id:' . $identity->id();
        }

        // The client address resolved through trusted proxies, so clients
        // behind one load balancer do not share a bucket.
        return 'ip:' . ClientIp::of($request);
    }
}
