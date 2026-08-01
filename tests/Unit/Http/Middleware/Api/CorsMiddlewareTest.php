<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware\Api;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\CorsMiddleware;

final class CorsMiddlewareTest extends TestCase
{
    private function request(string $method = 'GET'): ServerRequest
    {
        return new ServerRequest($method, new Uri('http://example.com/api/v1/widgets'));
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

    public function test_it_rejects_a_wildcard_origin_combined_with_credentials(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CorsMiddleware(['*'], allowCredentials: true);
    }

    public function test_an_allowed_origin_gets_the_allow_origin_header_echoed_back(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);
        $request = $this->request()->withHeader('Origin', 'https://app.example.com');

        $response = $middleware->process($request, $this->handler());

        self::assertSame('https://app.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertSame('Origin', $response->getHeaderLine('Vary'));
    }

    public function test_a_disallowed_origin_gets_no_cors_headers(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);
        $request = $this->request()->withHeader('Origin', 'https://evil.example.com');

        $response = $middleware->process($request, $this->handler());

        self::assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
    }

    public function test_a_same_origin_request_with_no_origin_header_is_untouched(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);

        $response = $middleware->process($this->request(), $this->handler());

        self::assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
    }

    public function test_credentials_header_is_only_added_when_configured(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com'], allowCredentials: true);
        $request = $this->request()->withHeader('Origin', 'https://app.example.com');

        $response = $middleware->process($request, $this->handler());

        self::assertSame('true', $response->getHeaderLine('Access-Control-Allow-Credentials'));
    }

    public function test_a_preflight_request_short_circuits_before_reaching_the_handler(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);
        $request = $this->request('OPTIONS')
            ->withHeader('Origin', 'https://app.example.com')
            ->withHeader('Access-Control-Request-Method', 'POST');

        $handlerCalled = false;
        $handler = new class (function () use (&$handlerCalled) {
            $handlerCalled = true;
        }) implements RequestHandlerInterface {
            public function __construct(private readonly \Closure $onHandle)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                ($this->onHandle)();
                return new Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertFalse($handlerCalled);
        self::assertSame(204, $response->getStatusCode());
    }

    public function test_a_preflight_response_carries_methods_headers_and_max_age(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com'], ['GET', 'POST'], ['Content-Type'], maxAgeSeconds: 300);
        $request = $this->request('OPTIONS')
            ->withHeader('Origin', 'https://app.example.com')
            ->withHeader('Access-Control-Request-Method', 'POST');

        $response = $middleware->process($request, $this->handler());

        self::assertSame('GET, POST', $response->getHeaderLine('Access-Control-Allow-Methods'));
        self::assertSame('Content-Type', $response->getHeaderLine('Access-Control-Allow-Headers'));
        self::assertSame('300', $response->getHeaderLine('Access-Control-Max-Age'));
    }

    public function test_a_preflight_from_a_disallowed_origin_gets_no_cors_headers(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);
        $request = $this->request('OPTIONS')
            ->withHeader('Origin', 'https://evil.example.com')
            ->withHeader('Access-Control-Request-Method', 'POST');

        $response = $middleware->process($request, $this->handler());

        self::assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
    }

    public function test_an_options_request_without_the_preflight_header_is_not_treated_as_preflight(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);
        $request = $this->request('OPTIONS')->withHeader('Origin', 'https://app.example.com');

        $response = $middleware->process($request, $this->handler(200));

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_an_existing_vary_header_is_preserved_and_extended(): void
    {
        $middleware = new CorsMiddleware(['https://app.example.com']);
        $request = $this->request()->withHeader('Origin', 'https://app.example.com');
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new Response(200))->withHeader('Vary', 'Accept-Encoding');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame('Accept-Encoding, Origin', $response->getHeaderLine('Vary'));
    }
}
