<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;
use Spider\Http\Exception\UnauthorizedHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiAuthMiddleware;
use Spider\Http\Middleware\Api\ApiErrorMiddleware;
use Spider\Security\Auth\ApiKeyGuard;
use Spider\Security\Auth\BearerGuard;
use Spider\Security\Auth\GuardInterface;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Observability\ErrorReporting\InMemoryErrorReporter;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Token\InMemoryTokenRepository;

/**
 * A refresh token is a credential for one thing only: getting a new token
 * pair through TokenService::rotate(). Presented to an API as a bearer token
 * or an API key, it must not authenticate the request; and a replayed
 * refresh token must end in 401, not a 500.
 */
final class TokenKindEnforcementTest extends TestCase
{
    private TokenService $tokens;
    private InMemoryCredentialStore $credentials;

    protected function setUp(): void
    {
        $this->tokens = new TokenService(new InMemoryTokenRepository(), new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1)), new FixedClock());
        $this->credentials = new InMemoryCredentialStore();
        $this->credentials->register('alice@example.com', new TestIdentity('1'), 'irrelevant-hash');
    }

    public function test_a_refresh_token_is_not_accepted_as_a_bearer_token(): void
    {
        $refresh = $this->tokens->issue(new TestIdentity('1'), kind: TokenKind::Refresh);
        $request = $this->request()->withHeader('Authorization', 'Bearer ' . $refresh->plaintext);

        $this->assertRejected(new BearerGuard($request, $this->tokens, $this->credentials), $request);
    }

    public function test_a_refresh_token_is_not_accepted_as_an_api_key(): void
    {
        $refresh = $this->tokens->issue(new TestIdentity('1'), kind: TokenKind::Refresh);
        $request = $this->request()->withHeader('X-Api-Key', $refresh->plaintext);

        $this->assertRejected(new ApiKeyGuard($request, $this->tokens, $this->credentials), $request);
    }

    public function test_a_replayed_refresh_token_is_a_401_and_revokes_the_family(): void
    {
        $first = $this->tokens->issue(new TestIdentity('1'), kind: TokenKind::Refresh);
        $second = $this->tokens->rotate($first->plaintext);
        $reporter = new InMemoryErrorReporter();
        $replay = new class ($this->tokens, $first->plaintext) implements RequestHandlerInterface {
            public function __construct(private readonly TokenService $tokens, private readonly string $plaintext)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->tokens->rotate($this->plaintext);

                return new Response(200);
            }
        };

        $response = (new ApiErrorMiddleware(new NullLogger(), $reporter))->process($this->request(), $replay);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame([], $reporter->reports());
        self::assertNull($this->tokens->resolve($second->refresh->plaintext));
        self::assertNull($this->tokens->resolve($second->access->plaintext));
    }

    private function assertRejected(GuardInterface $guard, ServerRequestInterface $request): void
    {
        self::assertNull($guard->user());

        $this->expectException(UnauthorizedHttpException::class);
        (new ApiAuthMiddleware($guard))->process($request, new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        });
    }

    private function request(): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets'));
    }
}
