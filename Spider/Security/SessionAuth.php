<?php

namespace Spider\Security;

final class SessionAuth implements AuthInterface
{
    private string $key;

    public function __construct(string $sessionKey = '_auth_uid')
    {
        $this->key = $sessionKey;
        if (session_status() === PHP_SESSION_NONE) {
            // Secure-by-default session cookie flags.
            session_set_cookie_params([
                'httponly' => true,
                'secure'   => isset($_SERVER['HTTPS']),
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function check(): bool
    {
        return isset($_SESSION[$this->key]) && $_SESSION[$this->key] !== null;
    }

    public function login(mixed $userId): void
    {
        $_SESSION[$this->key] = $userId;
        session_regenerate_id(true);
    }

    public function logout(): void
    {
        unset($_SESSION[$this->key]);
        session_regenerate_id(true);
    }

    public function id(): mixed
    {
        return $_SESSION[$this->key] ?? null;
    }
}
