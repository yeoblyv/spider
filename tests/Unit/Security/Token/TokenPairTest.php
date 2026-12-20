<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Token;

use PHPUnit\Framework\TestCase;
use Spider\Security\Token\IssuedToken;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenPair;

final class TokenPairTest extends TestCase
{
    public function test_it_holds_an_access_and_a_refresh_token_of_one_family(): void
    {
        $pair = new TokenPair($this->token('a', 'f', TokenKind::Access), $this->token('r', 'f', TokenKind::Refresh));

        self::assertSame('a', $pair->access->id);
        self::assertSame('r', $pair->refresh->id);
        self::assertSame('f', $pair->family());
    }

    public function test_tokens_of_different_families_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TokenPair($this->token('a', 'f1', TokenKind::Access), $this->token('r', 'f2', TokenKind::Refresh));
    }

    public function test_swapped_kinds_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TokenPair($this->token('r', 'f', TokenKind::Refresh), $this->token('a', 'f', TokenKind::Access));
    }

    private function token(string $id, string $family, TokenKind $kind): IssuedToken
    {
        return new IssuedToken($id, 'plaintext-' . $id, $family, $kind, [], new \DateTimeImmutable('2026-01-15T12:00:00+00:00'));
    }
}
