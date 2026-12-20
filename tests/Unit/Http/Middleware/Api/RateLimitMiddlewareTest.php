<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware\Api;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\ClientIp;
use Spider\Http\Exception\TooManyRequestsHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiAuthMiddleware;
use Spider\Http\Middleware\Api\RateLimitMiddleware;
use Tests\Fixtures\Http\RateLimit\InMemoryRateLimiter;
use Tests\Fixtures\Security\Auth\TestIdentity;

final class RateLimitMiddlewareTest extends TestCase
{
    private function request(string $ip = '203.0.113.1'): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets'), null, ['REMOTE_ADDR' => $ip]);
    }

    private function handler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        };
    }

    public function test_requests_within_the_limit_pass_through_with_rate_limit_headers(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 5, windowSeconds: 60);

        $response = $middleware->process($this->request(), $this->handler());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('5', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('4', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    public function test_exceeding_the_limit_throws_429_with_retry_after(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 1, windowSeconds: 60);

        $middleware->process($this->request(), $this->handler());

        try {
            $middleware->process($this->request(), $this->handler());
            self::fail('Expected TooManyRequestsHttpException.');
        } catch (TooManyRequestsHttpException $e) {
            self::assertSame(429, $e->getStatusCode());
            self::assertSame('60', $e->getHeaders()['Retry-After']);
        }
    }

    public function test_different_ips_are_limited_independently(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 1, windowSeconds: 60);

        $middleware->process($this->request('203.0.113.1'), $this->handler());
        $response = $middleware->process($this->request('203.0.113.2'), $this->handler());

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_an_authenticated_identity_is_keyed_separately_from_its_ip(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 1, windowSeconds: 60);
        $request = $this->request()->withAttribute(ApiAuthMiddleware::IDENTITY_ATTRIBUTE, new TestIdentity('9'));

        $middleware->process($request, $this->handler());

        // Same IP, no identity attribute — a different key, so it is not affected by the identity's hit.
        $response = $middleware->process($this->request(), $this->handler());

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_an_excepted_path_is_never_throttled(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 1, windowSeconds: 60, except: ['/api/v1/health']);
        $request = new ServerRequest('GET', new Uri('http://example.com/api/v1/health'), null, ['REMOTE_ADDR' => '203.0.113.1']);

        $middleware->process($request, $this->handler());
        $response = $middleware->process($request, $this->handler());

        self::assertSame(200, $response->getStatusCode());
        self::assertFalse($response->hasHeader('X-RateLimit-Limit'));
    }

    public function test_an_excepted_path_does_not_affect_a_non_excepted_paths_limit(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 1, windowSeconds: 60, except: ['/api/v1/health']);
        $health = new ServerRequest('GET', new Uri('http://example.com/api/v1/health'), null, ['REMOTE_ADDR' => '203.0.113.1']);

        $middleware->process($health, $this->handler());
        $middleware->process($health, $this->handler());
        $response = $middleware->process($this->request('203.0.113.1'), $this->handler());

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_clients_behind_one_proxy_are_limited_by_their_resolved_address(): void
    {
        $middleware = new RateLimitMiddleware(new InMemoryRateLimiter(), limit: 1, windowSeconds: 60);
        $first = $this->request('10.0.0.5')->withAttribute(ClientIp::ATTRIBUTE, '1.2.3.4');
        $second = $this->request('10.0.0.5')->withAttribute(ClientIp::ATTRIBUTE, '5.6.7.8');

        $middleware->process($first, $this->handler());
        $response = $middleware->process($second, $this->handler());

        self::assertSame(200, $response->getStatusCode());
        $this->expectException(TooManyRequestsHttpException::class);
        $middleware->process($first, $this->handler());
    }
}
