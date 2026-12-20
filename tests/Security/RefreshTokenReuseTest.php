<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiAuthMiddleware;
use Spider\Http\Middleware\Api\ApiErrorMiddleware;
use Spider\Security\Auth\BearerGuard;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\TokenReuseException;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Token\InMemoryTokenRepository;

/**
 * A login hands out an access token and a refresh token of one family. Once
 * a refresh token is presented again after it was rotated, whoever holds a
 * copy must not keep API access: every access token of the family, the
 * login's and the rotated one, is answered with 401.
 */
final class RefreshTokenReuseTest extends TestCase
{
    private TokenService $tokens;
    private InMemoryCredentialStore $credentials;

    protected function setUp(): void
    {
        $this->tokens = new TokenService(new InMemoryTokenRepository(), new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1)), new FixedClock());
        $this->credentials = new InMemoryCredentialStore();
    }

    /** @return iterable<string, array{int|string}> */
    public static function subjectIds(): iterable
    {
        yield 'integer id' => [7];
        yield 'string id' => ['7'];
    }

    #[DataProvider('subjectIds')]
    public function test_access_tokens_of_the_family_get_401_after_refresh_token_reuse(int|string $subjectId): void
    {
        $who = new TestIdentity($subjectId);
        $this->credentials->register('alice@example.com', $who, 'irrelevant-hash');
        $login = $this->tokens->issuePair($who, ['reports:read']);
        $rotated = $this->tokens->rotate($login->refresh->plaintext);
        self::assertSame(200, $this->get($login->access->plaintext)->getStatusCode());
        self::assertSame(200, $this->get($rotated->access->plaintext)->getStatusCode());

        try {
            $this->tokens->rotate($login->refresh->plaintext);
            self::fail('A replayed refresh token must be rejected.');
        } catch (TokenReuseException) {
        }

        foreach ([$login->access, $rotated->access] as $access) {
            $response = $this->get($access->plaintext);
            self::assertSame(401, $response->getStatusCode());
            self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
        }
    }

    private function get(string $accessToken): ResponseInterface
    {
        $request = (new ServerRequest('GET', new Uri('http://example.com/api/v1/reports')))
            ->withHeader('Authorization', 'Bearer ' . $accessToken);
        $guard = new BearerGuard($request, $this->tokens, $this->credentials);
        $auth = new ApiAuthMiddleware($guard);
        $endpoint = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        };

        return (new ApiErrorMiddleware(new NullLogger()))->process($request, new class ($auth, $endpoint) implements RequestHandlerInterface {
            public function __construct(private readonly ApiAuthMiddleware $auth, private readonly RequestHandlerInterface $endpoint)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->auth->process($request, $this->endpoint);
            }
        });
    }
}
