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
use Spider\Http\Middleware\AuthEnforceMiddleware;
use Spider\Security\Auth\GuardInterface;
use Spider\Security\Auth\Identity;

final class AuthEnforceMiddlewareTest extends TestCase
{
    private function guard(bool $authenticated): GuardInterface
    {
        return new class ($authenticated) implements GuardInterface {
            public function __construct(private readonly bool $authenticated)
            {
            }
            public function attempt(string $id, string $secret): Identity
            {
                throw new \BadMethodCallException('not used in this test');
            }
            public function check(): bool
            {
                return $this->authenticated;
            }
            public function user(): ?Identity
            {
                return null;
            }
            public function logout(): void
            {
            }
        };
    }

    private function nextHandler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        };
    }

    public function test_an_unauthenticated_request_to_a_protected_path_redirects_to_login(): void
    {
        $middleware = new AuthEnforceMiddleware($this->guard(false), except: []);

        $response = $middleware->process(new ServerRequest('GET', new Uri('http://example.com/dashboard')), $this->nextHandler());

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine('Location'));
    }

    public function test_an_authenticated_request_passes_through(): void
    {
        $middleware = new AuthEnforceMiddleware($this->guard(true), except: []);

        $response = $middleware->process(new ServerRequest('GET', new Uri('http://example.com/dashboard')), $this->nextHandler());

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_an_excepted_path_passes_through_even_when_unauthenticated(): void
    {
        $middleware = new AuthEnforceMiddleware($this->guard(false), except: ['/login']);

        $response = $middleware->process(new ServerRequest('GET', new Uri('http://example.com/login')), $this->nextHandler());

        self::assertSame(200, $response->getStatusCode());
    }
}
