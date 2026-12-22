<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\TrustedUpstream;
use Spider\Observability\Tracing\TraceContext;
use Spider\Observability\Tracing\Tracer;

/**
 * Starts a root span for the request, continuing an incoming W3C
 * `traceparent` when it is valid and came through a trusted proxy
 * ({@see TrustedUpstream}), or starting a fresh trace otherwise,
 * and always ends/exports it — even when a downstream throws, since a span
 * for a failed request is at least as valuable as one for a successful one.
 * Positioned after {@see CorrelationIdMiddleware} so the span can carry the
 * same correlation ID other logs use.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class TracingMiddleware implements MiddlewareInterface
{
    public const SPAN_ATTRIBUTE = 'trace.span';

    public function __construct(private readonly Tracer $tracer)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Only a trusted proxy may continue a trace; a client starts a new one.
        $incoming = TrustedUpstream::of($request) ? $request->getHeaderLine('traceparent') : null;
        $context = TraceContext::parse($incoming) ?? TraceContext::generate();
        $span = $this->tracer->startSpan($this->spanName($request), $context);
        $span->setAttribute('http.method', $request->getMethod());
        $span->setAttribute('http.target', $request->getUri()->getPath());

        $correlationId = $request->getAttribute(CorrelationIdMiddleware::ATTRIBUTE);
        if (is_string($correlationId)) {
            $span->setAttribute('correlation_id', $correlationId);
        }

        try {
            $response = $handler->handle($request->withAttribute(self::SPAN_ATTRIBUTE, $span));
            $span->setAttribute('http.status_code', $response->getStatusCode());

            return $response->hasHeader('traceparent') ? $response : $response->withHeader('traceparent', $context->toHeader());
        } catch (\Throwable $e) {
            $span->setAttribute('error', true);
            $span->setAttribute('error.type', $e::class);
            throw $e;
        } finally {
            $this->tracer->endSpan($span);
        }
    }

    private function spanName(ServerRequestInterface $request): string
    {
        return strtoupper($request->getMethod()) . ' ' . $request->getUri()->getPath();
    }
}
