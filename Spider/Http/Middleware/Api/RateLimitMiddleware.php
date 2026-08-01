<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\TooManyRequestsHttpException;
use Spider\Http\RateLimit\RateLimiterInterface;
use Spider\Security\Auth\Identity;

/**
 * Per-identity (when {@see ApiAuthMiddleware} ran first and attached one) or
 * per-IP rate limiting, returning 429 + Retry-After over the limit
 * (docs/security-and-api-spec.md §I.8). Every response — allowed or not —
 * carries X-RateLimit-Limit/Remaining.
 */
final class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly RateLimiterInterface $limiter,
        private readonly int $limit = 60,
        private readonly int $windowSeconds = 60,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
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

        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : 'unknown';

        return "ip:{$ip}";
    }
}
