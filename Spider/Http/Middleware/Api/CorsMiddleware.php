<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;

/**
 * Strict CORS: an explicit origin allow-list, never a wildcard combined with
 * credentials, and correct preflight handling (docs/security-and-api-spec.md
 * §I.7). A cross-origin request whose Origin is not on the allow-list gets
 * no CORS headers at all — fail closed, the browser blocks it.
 */
final class CorsMiddleware implements MiddlewareInterface
{
    /**
     * @param list<string> $allowedOrigins Exact origins (e.g. "https://app.example.com"), or ["*"] for a public,
     *                                      non-credentialed API. Must not be ["*"] together with $allowCredentials.
     * @param list<string> $allowedMethods
     * @param list<string> $allowedHeaders
     */
    public function __construct(
        private readonly array $allowedOrigins,
        private readonly array $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
        private readonly array $allowedHeaders = ['Content-Type', 'Authorization'],
        private readonly bool $allowCredentials = false,
        private readonly int $maxAgeSeconds = 600,
    ) {
        if ($allowCredentials && in_array('*', $allowedOrigins, true)) {
            throw new \InvalidArgumentException('CORS must not combine a wildcard origin with credentials.');
        }
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $origin = $request->getHeaderLine('Origin');

        if ($request->getMethod() === 'OPTIONS' && $request->getHeaderLine('Access-Control-Request-Method') !== '') {
            return $this->preflightResponse($origin);
        }

        $response = $handler->handle($request);

        if ($origin === '' || !$this->isAllowedOrigin($origin)) {
            return $response;
        }

        $response = $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Vary', $this->mergedVary($response));

        if ($this->allowCredentials) {
            $response = $response->withHeader('Access-Control-Allow-Credentials', 'true');
        }

        return $response;
    }

    private function preflightResponse(string $origin): ResponseInterface
    {
        $response = new Response(204);

        if ($origin === '' || !$this->isAllowedOrigin($origin)) {
            return $response;
        }

        $response = $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods))
            ->withHeader('Access-Control-Allow-Headers', implode(', ', $this->allowedHeaders))
            ->withHeader('Access-Control-Max-Age', (string)$this->maxAgeSeconds)
            ->withHeader('Vary', 'Origin');

        if ($this->allowCredentials) {
            $response = $response->withHeader('Access-Control-Allow-Credentials', 'true');
        }

        return $response;
    }

    private function isAllowedOrigin(string $origin): bool
    {
        return in_array($origin, $this->allowedOrigins, true) || in_array('*', $this->allowedOrigins, true);
    }

    private function mergedVary(ResponseInterface $response): string
    {
        $existing = $response->getHeaderLine('Vary');
        if ($existing === '') {
            return 'Origin';
        }

        $parts = array_map('trim', explode(',', $existing));
        return in_array('Origin', $parts, true) ? $existing : $existing . ', Origin';
    }
}
