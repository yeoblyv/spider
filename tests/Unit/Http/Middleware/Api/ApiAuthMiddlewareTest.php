<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware\Api;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\UnauthorizedHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiAuthMiddleware;
use Spider\Security\Auth\GuardInterface;
use Spider\Security\Auth\Identity;
use Spider\Security\Auth\TokenGuardInterface;
use Spider\Security\Token\TokenClaims;
use Spider\Security\Token\TokenKind;
use Tests\Fixtures\Security\Auth\TestIdentity;

final class ApiAuthMiddlewareTest extends TestCase
{
    private function guard(?Identity $identity): GuardInterface
    {
        return new class ($identity) implements GuardInterface {
            public function __construct(private readonly ?Identity $identity)
            {
            }
            public function attempt(string $id, string $secret): Identity
            {
                throw new \BadMethodCallException('not used');
            }
            public function check(): bool
            {
                return $this->identity !== null;
            }
            public function user(): ?Identity
            {
                return $this->identity;
            }
            public function logout(): void
            {
            }
        };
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

    private function request(): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets'));
    }

    public function test_an_authenticated_identity_is_attached_as_a_request_attribute(): void
    {
        [$handler, $captured] = $this->capturingHandler();
        $identity = new TestIdentity('7');

        (new ApiAuthMiddleware($this->guard($identity)))->process($this->request(), $handler);

        self::assertSame($identity, $captured()->getAttribute(ApiAuthMiddleware::IDENTITY_ATTRIBUTE));
    }

    public function test_no_identity_throws_401_with_www_authenticate(): void
    {
        [$handler] = $this->capturingHandler();

        try {
            (new ApiAuthMiddleware($this->guard(null)))->process($this->request(), $handler);
            self::fail('Expected UnauthorizedHttpException.');
        } catch (UnauthorizedHttpException $e) {
            self::assertSame(401, $e->getStatusCode());
            self::assertSame('Bearer', $e->getHeaders()['WWW-Authenticate']);
        }
    }

    public function test_the_scheme_is_configurable(): void
    {
        [$handler] = $this->capturingHandler();

        try {
            (new ApiAuthMiddleware($this->guard(null), scheme: 'ApiKey'))->process($this->request(), $handler);
            self::fail('Expected UnauthorizedHttpException.');
        } catch (UnauthorizedHttpException $e) {
            self::assertSame('ApiKey', $e->getHeaders()['WWW-Authenticate']);
        }
    }

    public function test_a_token_guard_attaches_the_token_claims(): void
    {
        $claims = new TokenClaims('t1', '1', 'f1', TokenKind::Access, ['read'], new \DateTimeImmutable('+1 hour'));
        $guard = new class ($claims) implements TokenGuardInterface {
            public function __construct(private readonly TokenClaims $claims)
            {
            }
            public function attempt(string $id, string $secret): Identity
            {
                throw new \BadMethodCallException('not used');
            }
            public function check(): bool
            {
                return true;
            }
            public function user(): Identity
            {
                return new TestIdentity('1');
            }
            public function logout(): void
            {
            }
            public function claims(): TokenClaims
            {
                return $this->claims;
            }
        };
        [$handler, $captured] = $this->capturingHandler();

        (new ApiAuthMiddleware($guard))->process($this->request(), $handler);

        self::assertSame($claims, $captured()?->getAttribute(ApiAuthMiddleware::CLAIMS_ATTRIBUTE));
    }

    public function test_a_guard_without_tokens_attaches_no_claims(): void
    {
        [$handler, $captured] = $this->capturingHandler();

        (new ApiAuthMiddleware($this->guard(new TestIdentity('1'))))->process($this->request(), $handler);

        self::assertNull($captured()?->getAttribute(ApiAuthMiddleware::CLAIMS_ATTRIBUTE));
    }

    public function test_an_authenticated_response_is_marked_no_store(): void
    {
        [$handler] = $this->capturingHandler();

        $response = (new ApiAuthMiddleware($this->guard(new TestIdentity('7'))))->process($this->request(), $handler);

        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function test_a_cache_control_set_by_the_handler_is_kept(): void
    {
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new Response(200))->withHeader('Cache-Control', 'private, max-age=60');
            }
        };

        $response = (new ApiAuthMiddleware($this->guard(new TestIdentity('7'))))->process($this->request(), $handler);

        self::assertSame('private, max-age=60', $response->getHeaderLine('Cache-Control'));
    }
}
