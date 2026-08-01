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
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Security\Csp\Nonce;

final class SecurityHeadersMiddlewareTest extends TestCase
{
    private function request(): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/'));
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

    public function test_it_sets_the_baseline_security_headers(): void
    {
        $response = (new SecurityHeadersMiddleware(new Nonce()))->process($this->request(), $this->handler());

        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('strict-origin-when-cross-origin', $response->getHeaderLine('Referrer-Policy'));
        self::assertSame('SAMEORIGIN', $response->getHeaderLine('X-Frame-Options'));
        self::assertNotSame('', $response->getHeaderLine('Permissions-Policy'));
    }

    public function test_csp_is_set_by_default_and_carries_the_request_nonce(): void
    {
        $nonce = new Nonce();
        $response = (new SecurityHeadersMiddleware($nonce))->process($this->request(), $this->handler());

        self::assertStringContainsString("'nonce-{$nonce->get()}'", $response->getHeaderLine('Content-Security-Policy'));
    }

    public function test_csp_can_be_disabled(): void
    {
        $response = (new SecurityHeadersMiddleware(new Nonce(), enableCsp: false))->process($this->request(), $this->handler());

        self::assertFalse($response->hasHeader('Content-Security-Policy'));
    }

    public function test_the_configured_csp_policy_is_used_verbatim_aside_from_the_nonce(): void
    {
        $response = (new SecurityHeadersMiddleware(new Nonce(), csp: "default-src 'none'"))
            ->process($this->request(), $this->handler());

        self::assertStringStartsWith("default-src 'none'", $response->getHeaderLine('Content-Security-Policy'));
    }
}
