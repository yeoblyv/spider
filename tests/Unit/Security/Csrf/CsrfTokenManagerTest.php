<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Csrf;

use PHPUnit\Framework\TestCase;
use Spider\Security\Csrf\CsrfTokenManager;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Http\Session\UnusableSession;

final class CsrfTokenManagerTest extends TestCase
{
    public function test_a_token_is_created_once_and_kept_in_the_session(): void
    {
        $session = new InMemorySession();
        $tokens = new CsrfTokenManager($session);

        $token = $tokens->token();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertSame($token, $tokens->token());
        self::assertSame($token, $session->get(CsrfTokenManager::SESSION_KEY));
    }

    public function test_only_the_current_token_validates(): void
    {
        $tokens = new CsrfTokenManager(new InMemorySession());
        $token = $tokens->token();

        self::assertTrue($tokens->validate($token));
        self::assertFalse($tokens->validate(strrev($token)));
    }

    public function test_empty_and_missing_tokens_never_validate(): void
    {
        $fresh = new CsrfTokenManager(new InMemorySession());
        self::assertFalse($fresh->validate(''));
        self::assertFalse($fresh->validate(null));

        $fresh->token();
        self::assertFalse($fresh->validate(''));
        self::assertFalse($fresh->validate(null));
    }

    public function test_a_missing_or_empty_submission_is_refused_without_reading_the_session(): void
    {
        $tokens = new CsrfTokenManager(new UnusableSession());

        self::assertFalse($tokens->validate(null));
        self::assertFalse($tokens->validate(''));
    }

    public function test_rotate_replaces_the_token(): void
    {
        $tokens = new CsrfTokenManager(new InMemorySession());
        $old = $tokens->token();

        $new = $tokens->rotate();

        self::assertNotSame($old, $new);
        self::assertFalse($tokens->validate($old));
        self::assertTrue($tokens->validate($new));
    }
}
