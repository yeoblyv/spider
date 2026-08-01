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
}
