<?php

declare(strict_types=1);

namespace Spider\Http\Session;

/**
 * The one place Spider touches PHP's native session mechanism ($_SESSION,
 * session_*()) — every consumer (e.g. SessionGuard) depends on
 * SessionInterface instead, the same seam pattern used for the request
 * (ServerRequestFactory::fromGlobals()) and formerly applied to Nonce/DB
 * (closes the same class of issue as audit finding F-07).
 *
 * $handler, when given, replaces PHP's default file-based session storage
 * with a shared store (e.g. {@see \Spider\Session\RedisSessionHandler}) — the
 * "session" entry in roadmap §5's swappable-backend requirement, since the
 * default file handler only works on a single server without a shared
 * filesystem.
 */
final class NativeSession implements SessionInterface
{
    public function __construct(private readonly ?\SessionHandlerInterface $handler = null)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
            if ($this->handler !== null) {
                session_set_save_handler($this->handler, true);
            }
            session_start();
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function has(string $key): bool
    {
        $this->start();
        return isset($_SESSION[$key]);
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        $this->start();
        session_regenerate_id($deleteOldSession);
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];
        session_destroy();
    }
}
