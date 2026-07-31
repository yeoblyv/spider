<?php

declare(strict_types=1);

namespace Spider\Security\Csrf;

final class TokenManager
{
    private const KEY = '_csrf_token';

    public static function ensureStarted(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    public static function getToken(): string
    {
        self::ensureStarted();
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function validate(?string $token): bool
    {
        self::ensureStarted();
        $expected = $_SESSION[self::KEY] ?? '';
        return is_string($token) && hash_equals($expected, $token);
    }
}
