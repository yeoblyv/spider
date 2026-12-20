<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\CorrelationIdMiddleware;
use Spider\Http\Middleware\TracingMiddleware;
use Spider\Http\TrustedUpstream;
use Spider\Observability\Tracing\Tracer;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Observability\Tracing\InMemorySpanExporter;

final class TracingMiddlewareTest extends TestCase
{
    private InMemorySpanExporter $exporter;
    private TracingMiddleware $middleware;

    protected function setUp(): void
    {
        $this->exporter = new InMemorySpanExporter();
        $this->middleware = new TracingMiddleware(new Tracer(new FixedClock(), $this->exporter));
    }

    private function request(): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets'));
    }

    private function handler(int $status = 200): RequestHandlerInterface
    {
        return new class ($status) implements RequestHandlerInterface {
            public function __construct(private readonly int $status)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response($this->status);
            }
        };
    }

    public function test_a_successful_request_exports_a_span_with_the_status_code(): void
    {
        $this->middleware->process($this->request(), $this->handler(200));

        $span = $this->exporter->exported()[0];
        self::assertSame('GET /api/v1/widgets', $span->name);
        self::assertSame(200, $span->attributes()['http.status_code']);
        self::assertNotNull($span->endedAt());
    }

    public function test_the_response_carries_a_traceparent_header(): void
    {
        $response = $this->middleware->process($this->request(), $this->handler());

        self::assertMatchesRegularExpression('/^00-[0-9a-f]{32}-[0-9a-f]{16}-0[01]$/', $response->getHeaderLine('traceparent'));
    }

    public function test_a_traceparent_from_a_trusted_proxy_is_continued(): void
    {
        $incoming = '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01';
        $request = $this->request()
            ->withHeader('traceparent', $incoming)
            ->withAttribute(TrustedUpstream::ATTRIBUTE, true);

        $this->middleware->process($request, $this->handler());

        $span = $this->exporter->exported()[0];
        self::assertSame('4bf92f3577b34da6a3ce929d0e0e4736', $span->traceId);
    }

    public function test_a_traceparent_from_a_client_starts_a_new_trace(): void
    {
        $incoming = '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01';

        foreach ([$this->request(), $this->request()->withAttribute(TrustedUpstream::ATTRIBUTE, false)] as $request) {
            $response = $this->middleware->process($request->withHeader('traceparent', $incoming), $this->handler());

            self::assertStringNotContainsString('4bf92f3577b34da6a3ce929d0e0e4736', $response->getHeaderLine('traceparent'));
        }
        foreach ($this->exporter->exported() as $span) {
            self::assertNotSame('4bf92f3577b34da6a3ce929d0e0e4736', $span->traceId);
            self::assertNotSame('00f067aa0ba902b7', $span->spanId);
        }
    }

    public function test_a_downstream_exception_still_exports_the_span_and_marks_it_errored(): void
    {
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                throw new \RuntimeException('boom');
            }
        };

        try {
            $this->middleware->process($this->request(), $handler);
            self::fail('Expected the exception to propagate.');
        } catch (\RuntimeException) {
            // Expected — assertion is the span state below.
        }

        $span = $this->exporter->exported()[0];
        self::assertTrue($span->attributes()['error']);
        self::assertNotNull($span->endedAt());
    }

    public function test_the_correlation_id_is_carried_onto_the_span_when_present(): void
    {
        $request = $this->request()->withAttribute(CorrelationIdMiddleware::ATTRIBUTE, 'corr-123');

        $this->middleware->process($request, $this->handler());

        self::assertSame('corr-123', $this->exporter->exported()[0]->attributes()['correlation_id']);
    }
}
