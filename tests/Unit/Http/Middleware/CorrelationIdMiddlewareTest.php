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
use Spider\Http\TrustedUpstream;

final class CorrelationIdMiddlewareTest extends TestCase
{
    private function request(): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/'));
    }

    /** A request that came through a trusted proxy, as ServerRequestFactory marks it. */
    private function trusted(): ServerRequest
    {
        return $this->request()->withAttribute(TrustedUpstream::ATTRIBUTE, true);
    }

    /** @return array{0: RequestHandlerInterface, 1: \Closure(): ?ServerRequestInterface} */
    private function capturingHandler(): array
    {
        $captured = null;
        $handler = new class (function (ServerRequestInterface $r) use (&$captured) {
            $captured = $r;
        }) implements RequestHandlerInterface {
            public function __construct(private readonly \Closure $onHandle)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                ($this->onHandle)($request);

                return new Response(200);
            }
        };

        return [$handler, function () use (&$captured) {
            return $captured;
        }];
    }

    public function test_a_generated_id_is_attached_to_the_request_and_the_response(): void
    {
        [$handler, $captured] = $this->capturingHandler();

        $response = (new CorrelationIdMiddleware())->process($this->request(), $handler);

        $attached = $captured()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE);
        self::assertIsString($attached);
        self::assertNotSame('', $attached);
        self::assertSame($attached, $response->getHeaderLine('X-Request-Id'));
    }

    public function test_two_requests_get_different_generated_ids(): void
    {
        [$handlerA, $capturedA] = $this->capturingHandler();
        [$handlerB, $capturedB] = $this->capturingHandler();
        $middleware = new CorrelationIdMiddleware();

        $middleware->process($this->request(), $handlerA);
        $middleware->process($this->request(), $handlerB);

        self::assertNotSame($capturedA()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE), $capturedB()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE));
    }

    public function test_an_id_from_a_client_is_replaced(): void
    {
        foreach ([$this->request(), $this->request()->withAttribute(TrustedUpstream::ATTRIBUTE, false)] as $request) {
            [$handler, $captured] = $this->capturingHandler();

            $response = (new CorrelationIdMiddleware())->process($request->withHeader('X-Request-Id', 'client-chosen-id'), $handler);

            self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string)$captured()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE));
            self::assertNotSame('client-chosen-id', $response->getHeaderLine('X-Request-Id'));
        }
    }

    public function test_a_valid_id_from_a_trusted_proxy_is_reused(): void
    {
        [$handler, $captured] = $this->capturingHandler();
        $request = $this->trusted()->withHeader('X-Request-Id', 'upstream-id-123');

        $response = (new CorrelationIdMiddleware())->process($request, $handler);

        self::assertSame('upstream-id-123', $captured()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE));
        self::assertSame('upstream-id-123', $response->getHeaderLine('X-Request-Id'));
    }

    public function test_an_incoming_id_with_disallowed_characters_is_replaced(): void
    {
        // A value that is a legal HTTP header (so it survives withHeader()'s
        // own CR/LF/NUL check) but outside this middleware's own, stricter
        // ID charset.
        [$handler, $captured] = $this->capturingHandler();
        $request = $this->trusted()->withHeader('X-Request-Id', 'not an id; has spaces');

        (new CorrelationIdMiddleware())->process($request, $handler);

        self::assertNotSame('not an id; has spaces', $captured()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE));
    }

    public function test_an_overly_long_incoming_id_is_replaced(): void
    {
        [$handler, $captured] = $this->capturingHandler();
        $request = $this->trusted()->withHeader('X-Request-Id', str_repeat('a', 101));

        (new CorrelationIdMiddleware())->process($request, $handler);

        self::assertNotSame(str_repeat('a', 101), $captured()?->getAttribute(CorrelationIdMiddleware::ATTRIBUTE));
    }

    public function test_it_does_not_overwrite_a_response_header_the_handler_already_set(): void
    {
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new Response(200))->withHeader('X-Request-Id', 'handler-set-this');
            }
        };

        $response = (new CorrelationIdMiddleware())->process($this->request(), $handler);

        self::assertSame('handler-set-this', $response->getHeaderLine('X-Request-Id'));
    }
}
