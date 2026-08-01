<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiErrorMiddleware;
use Spider\Http\Middleware\Api\CorsMiddleware;
use Spider\Http\Middleware\MiddlewareQueue;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Security\Csp\Nonce;

/**
 * Regression test for the same class of ordering bug MiddlewarePipelineTest
 * covers on the web pipeline: SecurityHeadersMiddleware and CorsMiddleware
 * post-process the response after next() returns, so if ApiErrorMiddleware
 * sat above them, an exception caught below would skip their code entirely
 * and an error response would reach the client with neither header set.
 */
final class ApiMiddlewarePipelineTest extends TestCase
{
    public function test_security_and_cors_headers_apply_to_a_response_produced_by_the_api_error_middleware(): void
    {
        $middlewares = [
            new SecurityHeadersMiddleware(new Nonce(), false),
            new CorsMiddleware(['https://app.example.com']),
            new ApiErrorMiddleware(),
        ];

        $queue = new MiddlewareQueue($middlewares, $this->throwing(new \RuntimeException('boom')));
        $request = (new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets')))
            ->withHeader('Origin', 'https://app.example.com');

        $response = $queue->handle($request);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('https://app.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    private function throwing(\Throwable $e): RequestHandlerInterface
    {
        return new class ($e) implements RequestHandlerInterface {
            public function __construct(private readonly \Throwable $e)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                throw $this->e;
            }
        };
    }
}
