<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\CsrfMiddleware;
use Spider\Security\Csrf\CsrfTokenManager;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Http\Session\UnusableSession;

final class CsrfMiddlewareTest extends TestCase
{
    private CsrfTokenManager $tokens;

    protected function setUp(): void
    {
        $this->tokens = new CsrfTokenManager(new InMemorySession());
    }

    private function ok(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(204);
            }
        };
    }

    private function request(string $method, string $path = '/forms'): ServerRequest
    {
        return new ServerRequest($method, new Uri('http://example.com' . $path));
    }

    /** @return iterable<string, array{string}> */
    public static function protectedMethods(): iterable
    {
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            yield $method => [$method];
        }
    }

    #[DataProvider('protectedMethods')]
    public function test_a_state_changing_request_without_a_token_is_forbidden(string $method): void
    {
        $response = (new CsrfMiddleware($this->tokens))->process($this->request($method), $this->ok());

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('Forbidden: invalid CSRF token', (string) $response->getBody());
    }

    public function test_a_wrong_token_is_forbidden(): void
    {
        $this->tokens->token();

        $response = (new CsrfMiddleware($this->tokens))->process(
            $this->request('POST')->withParsedBody(['_csrf' => str_repeat('0', 64)]),
            $this->ok(),
        );

        self::assertSame(403, $response->getStatusCode());
    }

    public function test_a_body_token_passes(): void
    {
        $response = (new CsrfMiddleware($this->tokens))->process(
            $this->request('POST')->withParsedBody(['_csrf' => $this->tokens->token()]),
            $this->ok(),
        );

        self::assertSame(204, $response->getStatusCode());
    }

    public function test_a_header_token_passes(): void
    {
        $response = (new CsrfMiddleware($this->tokens))->process(
            $this->request('DELETE')->withHeader('X-CSRF-Token', $this->tokens->token()),
            $this->ok(),
        );

        self::assertSame(204, $response->getStatusCode());
    }

    /** @return iterable<string, array{string}> */
    public static function safeMethods(): iterable
    {
        yield 'GET' => ['GET'];
        yield 'HEAD' => ['HEAD'];
        yield 'OPTIONS' => ['OPTIONS'];
    }

    #[DataProvider('safeMethods')]
    public function test_a_safe_request_passes_without_touching_the_session(string $method): void
    {
        $tokens = new CsrfTokenManager(new UnusableSession());

        $response = (new CsrfMiddleware($tokens))->process($this->request($method), $this->ok());

        self::assertSame(204, $response->getStatusCode());
    }

    public function test_an_unsafe_request_without_a_token_is_refused_without_touching_the_session(): void
    {
        $tokens = new CsrfTokenManager(new UnusableSession());

        $response = (new CsrfMiddleware($tokens))->process($this->request('POST'), $this->ok());

        self::assertSame(403, $response->getStatusCode());
    }

    public function test_an_except_prefix_exempts_only_matching_paths(): void
    {
        $middleware = new CsrfMiddleware($this->tokens, ['/webhooks/*']);

        self::assertSame(204, $middleware->process($this->request('POST', '/webhooks/stripe'), $this->ok())->getStatusCode());
        self::assertSame(403, $middleware->process($this->request('POST', '/forms'), $this->ok())->getStatusCode());
    }
}
