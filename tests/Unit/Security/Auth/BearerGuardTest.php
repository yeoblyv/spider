<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth;

use PHPUnit\Framework\TestCase;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Security\Auth\BearerGuard;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Token\InMemoryTokenRepository;

final class BearerGuardTest extends TestCase
{
    private TokenService $tokens;
    private InMemoryCredentialStore $credentials;

    protected function setUp(): void
    {
        $crypto = new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1));
        $this->tokens = new TokenService(new InMemoryTokenRepository(), $crypto, new FixedClock());
        $this->credentials = new InMemoryCredentialStore();
        $this->credentials->register('alice@example.com', new TestIdentity('1'), 'irrelevant-hash');
    }

    private function requestWithAuthorization(?string $value): ServerRequest
    {
        $request = new ServerRequest('GET', new Uri('http://example.com/'));
        return $value === null ? $request : $request->withHeader('Authorization', $value);
    }

    public function test_a_valid_bearer_token_resolves_to_its_identity(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'));
        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials);

        self::assertTrue($guard->check());
        self::assertSame('1', $guard->user()?->id());
    }

    public function test_a_missing_authorization_header_does_not_authenticate(): void
    {
        $guard = new BearerGuard($this->requestWithAuthorization(null), $this->tokens, $this->credentials);

        self::assertFalse($guard->check());
    }

    public function test_a_non_bearer_authorization_header_does_not_authenticate(): void
    {
        $guard = new BearerGuard($this->requestWithAuthorization('Basic dXNlcjpwYXNz'), $this->tokens, $this->credentials);

        self::assertFalse($guard->check());
    }

    public function test_an_invalid_token_does_not_authenticate(): void
    {
        $guard = new BearerGuard($this->requestWithAuthorization('Bearer not-a-real-token'), $this->tokens, $this->credentials);

        self::assertFalse($guard->check());
    }

    public function test_a_revoked_token_does_not_authenticate(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'));
        $this->tokens->revoke($issued->id);

        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials);

        self::assertFalse($guard->check());
    }

    public function test_attempt_is_not_supported(): void
    {
        $guard = new BearerGuard($this->requestWithAuthorization(null), $this->tokens, $this->credentials);

        $this->expectException(\BadMethodCallException::class);
        $guard->attempt('id', 'secret');
    }

    public function test_logout_clears_the_resolved_identity(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'));
        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials);
        self::assertTrue($guard->check());

        $guard->logout();

        self::assertFalse($guard->check());
    }

    public function test_a_refresh_token_does_not_authenticate_by_default(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'), kind: TokenKind::Refresh);
        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials);

        self::assertNull($guard->user());
        self::assertNull($guard->claims());
    }

    public function test_the_accepted_token_kinds_are_configurable(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'), kind: TokenKind::Refresh);
        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials, [TokenKind::Refresh]);

        self::assertSame('1', $guard->user()?->id());
    }

    public function test_the_claims_of_the_presented_token_are_kept(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'), ['read', 'write']);
        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials);

        $claims = $guard->claims();
        self::assertNotNull($claims);
        self::assertSame($issued->id, $claims->id);
        self::assertSame(['read', 'write'], $claims->scopes);
    }

    public function test_logout_revokes_the_presented_token(): void
    {
        $issued = $this->tokens->issue(new TestIdentity('1'));
        $guard = new BearerGuard($this->requestWithAuthorization("Bearer {$issued->plaintext}"), $this->tokens, $this->credentials);

        $guard->logout();

        self::assertNull($guard->user());
        self::assertNull($this->tokens->resolve($issued->plaintext));
    }

    public function test_an_empty_list_of_accepted_kinds_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BearerGuard($this->requestWithAuthorization(null), $this->tokens, $this->credentials, []);
    }
}
