<?php

declare(strict_types=1);

namespace Spider\Security\Csrf;

use Spider\Http\Session\SessionInterface;

/**
 * The per-session CSRF token, stored through {@see SessionInterface} so the
 * configured session handler and cookie policy always apply.
 *
 * An empty token, on either side, never validates. {@see rotate()} replaces
 * the token; the session guard calls it on login and logout, so a token
 * seen before a privilege change is useless after it.
 *
 * @since 1.0.0
 */
final class CsrfTokenManager
{
    public const SESSION_KEY = '_csrf_token';

    public function __construct(private readonly SessionInterface $session)
    {
    }

    /** The current token, created on first use: 64 hex characters. */
    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        return is_string($token) && $token !== '' ? $token : $this->rotate();
    }

    /**
     * Constant-time check of a submitted token; false when either side is
     * missing or empty. A missing or empty submission is refused without
     * reading the session, so it starts none.
     */
    public function validate(#[\SensitiveParameter] ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $expected = $this->session->get(self::SESSION_KEY);
        if (!is_string($expected) || $expected === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    /** Stores and returns a fresh token. */
    public function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $token);

        return $token;
    }
}
