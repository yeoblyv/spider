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
 * with a shared store (e.g. {@see \Spider\Http\Session\RedisSessionHandler}) — the
 * "session" entry in roadmap §5's swappable-backend requirement, since the
 * default file handler only works on a single server without a shared
 * filesystem.
 *
 * One cookie policy: HttpOnly, SameSite (Lax by default), path `/`, and
 * Secure when the request is HTTPS. Sessions start in strict mode with
 * cookies only, so a session id the server never issued is replaced
 * instead of adopted.
 */
final class NativeSession implements SessionInterface
{
    private bool $started = false;

    /**
     * @param \SessionHandlerInterface|null $handler Storage; PHP's file storage when null.
     * @param bool|null $secure Secure cookie flag; when null, taken from the HTTPS server parameter.
     *                          Pass the resolved request scheme behind a TLS-terminating proxy.
     * @param string $sameSite The cookie's SameSite attribute.
     * @param string|null $name The session cookie name; PHP's default when null.
     */
    public function __construct(
        private readonly ?\SessionHandlerInterface $handler = null,
        private readonly ?bool $secure = null,
        private readonly string $sameSite = 'Lax',
        private readonly ?string $name = null,
    ) {
    }

    /** @throws \LogicException When a session was started without this object. */
    public function start(): void
    {
        if ($this->started && session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            throw new \LogicException('A PHP session was started outside NativeSession.');
        }

        $https = $_SERVER['HTTPS'] ?? '';
        session_set_cookie_params([
            'httponly' => true,
            'secure' => $this->secure ?? (is_string($https) && $https !== '' && strtolower($https) !== 'off'),
            'samesite' => $this->sameSite,
            'path' => '/',
        ]);
        if ($this->handler !== null) {
            session_set_save_handler($this->handler, true);
        }
        if ($this->name !== null) {
            session_name($this->name);
        }
        session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);
        $this->started = true;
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
        $this->started = false;
    }
}
