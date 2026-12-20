<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\TrustedUpstream;

/**
 * A correlation/request ID for tracing one request across logs, traces, and
 * the security audit log (roadmap §6). Reuses an incoming X-Request-Id
 * header only when the request came through a trusted proxy
 * ({@see TrustedUpstream}, configured with TRUSTED_PROXIES) and the value
 * looks legitimate; otherwise generates a fresh one, so a client cannot
 * choose the id written to the logs.
 *
 * Attaches the ID to the request as an attribute so anything downstream —
 * {@see RequestLogMiddleware}, a controller, the audit log — can include it
 * in its own log context explicitly; this middleware does not mutate the
 * logger itself; see docs for why (no ambient/global request state).
 * Positioned first in the pipeline so every other middleware's own logging
 * already has the attribute available.
 */
final class CorrelationIdMiddleware implements MiddlewareInterface
{
    public const ATTRIBUTE = 'correlation_id';
    private const HEADER = 'X-Request-Id';

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $id = $this->resolveId($request);

        $response = $handler->handle($request->withAttribute(self::ATTRIBUTE, $id));

        return $response->hasHeader(self::HEADER) ? $response : $response->withHeader(self::HEADER, $id);
    }

    private function resolveId(ServerRequestInterface $request): string
    {
        $incoming = TrustedUpstream::of($request) ? $request->getHeaderLine(self::HEADER) : '';

        return $this->isValid($incoming) ? $incoming : $this->generate();
    }

    /** Bounds length and charset so a client can't smuggle an arbitrarily large or control-character-laden value into logs via this header. */
    private function isValid(string $id): bool
    {
        return $id !== '' && strlen($id) <= 100 && preg_match('/^[A-Za-z0-9._-]+$/', $id) === 1;
    }

    private function generate(): string
    {
        return bin2hex(random_bytes(16));
    }
}
