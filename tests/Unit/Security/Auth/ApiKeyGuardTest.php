<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth;

use PHPUnit\Framework\TestCase;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Security\Auth\ApiKeyGuard;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Token\InMemoryTokenRepository;

final class ApiKeyGuardTest extends TestCase
{
    private TokenService $tokens;
    private InMemoryCredentialStore $credentials;

    protected function setUp(): void
    {
        $crypto = new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1));
        $this->tokens = new TokenService(new InMemoryTokenRepository(), $crypto, new FixedClock());
        $this->credentials = new InMemoryCredentialStore();
        $this->credentials->register('svc@example.com', new TestIdentity('9'), 'irrelevant-hash');
    }

    private function requestWithApiKey(?string $value, string $header = 'X-Api-Key'): ServerRequest
    {
        $request = new ServerRequest('GET', new Uri('http://example.com/'));
        return $value === null ? $request : $request->withHeader($header, $value);
    }

    public function test_a_valid_api_key_resolves_to_its_identity(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('9'));
        $guard = new ApiKeyGuard($this->requestWithApiKey($issued->plaintext), $this->tokens, $this->credentials);

        self::assertTrue($guard->check());
        self::assertSame('9', $guard->user()?->id());
    }

    public function test_a_missing_header_does_not_authenticate(): void
    {
        $guard = new ApiKeyGuard($this->requestWithApiKey(null), $this->tokens, $this->credentials);

        self::assertFalse($guard->check());
    }

    public function test_the_header_name_is_configurable(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('9'));
        $request = $this->requestWithApiKey($issued->plaintext, 'X-Custom-Key');

        $guard = new ApiKeyGuard($request, $this->tokens, $this->credentials, headerName: 'X-Custom-Key');

        self::assertTrue($guard->check());
    }

    public function test_an_invalid_key_does_not_authenticate(): void
    {
        $guard = new ApiKeyGuard($this->requestWithApiKey('not-a-real-key'), $this->tokens, $this->credentials);

        self::assertFalse($guard->check());
    }

    public function test_a_refresh_token_does_not_authenticate_by_default(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('9'), kind: TokenKind::Refresh);
        $guard = new ApiKeyGuard($this->requestWithApiKey($issued->plaintext), $this->tokens, $this->credentials);

        self::assertNull($guard->user());
    }

    public function test_the_claims_of_the_presented_key_are_kept_and_logout_revokes_it(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('9'), ['reports:read']);
        $guard = new ApiKeyGuard($this->requestWithApiKey($issued->plaintext), $this->tokens, $this->credentials);

        self::assertTrue($guard->claims()?->hasScope('reports:read'));

        $guard->logout();
        self::assertNull($this->tokens->resolve($issued->plaintext));
    }
}
