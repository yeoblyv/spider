<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware\Api;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\ForbiddenHttpException;
use Spider\Http\Exception\UnauthorizedHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiAuthMiddleware;
use Spider\Http\Middleware\Api\RequireScopeMiddleware;
use Spider\Security\Token\TokenClaims;
use Spider\Security\Token\TokenKind;

final class RequireScopeMiddlewareTest extends TestCase
{
    /** @param list<string> $scopes */
    private function request(?array $scopes): ServerRequest
    {
        $request = new ServerRequest('GET', new Uri('http://example.com/api/v1/reports'));
        if ($scopes === null) {
            return $request;
        }

        return $request->withAttribute(
            ApiAuthMiddleware::CLAIMS_ATTRIBUTE,
            new TokenClaims('t1', '1', 'f1', TokenKind::Access, $scopes, new \DateTimeImmutable('+1 hour')),
        );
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

    public function test_a_token_with_every_required_scope_passes(): void
    {
        $response = (new RequireScopeMiddleware(['read']))->process($this->request(['read', 'write']), $this->ok());

        self::assertSame(204, $response->getStatusCode());
    }

    public function test_a_missing_scope_is_forbidden_with_an_insufficient_scope_challenge(): void
    {
        try {
            (new RequireScopeMiddleware(['write', 'admin']))->process($this->request(['read', 'write']), $this->ok());
            self::fail('A missing scope must be rejected.');
        } catch (ForbiddenHttpException $e) {
            self::assertSame(403, $e->getStatusCode());
            self::assertSame(['WWW-Authenticate' => 'Bearer error="insufficient_scope", scope="write admin"'], $e->getHeaders());
        }
    }

    public function test_a_request_without_token_claims_is_unauthenticated(): void
    {
        try {
            (new RequireScopeMiddleware(['read'], 'ApiKey'))->process($this->request(null), $this->ok());
            self::fail('A request without claims must be rejected.');
        } catch (UnauthorizedHttpException $e) {
            self::assertSame(['WWW-Authenticate' => 'ApiKey'], $e->getHeaders());
        }
    }

    public function test_a_scope_that_would_break_the_header_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RequireScopeMiddleware(['read" admin="yes']);
    }
}
