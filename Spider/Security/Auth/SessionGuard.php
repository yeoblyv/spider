<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Psr\Clock\ClockInterface;
use Spider\Http\Session\SessionInterface;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Password\PasswordHasherInterface;

/**
 * Password-based login against the session (docs/auth-toolkit-spec.md §4).
 *
 * Anti-enumeration: attempt() runs a password_verify()-shaped check against
 * a fixed dummy hash even when the identifier does not exist, and returns
 * the exact same exception message either way, so neither response content
 * nor timing reveals whether an account exists.
 *
 * Session lifecycle: the session ID is rotated on both login and logout
 * (fixation prevention), and user() enforces idle + absolute timeouts,
 * logging out and returning null once either elapses.
 */
final class SessionGuard implements GuardInterface
{
    private const KEY_USER_ID = '_auth_user_id';
    private const KEY_STARTED_AT = '_auth_started_at';
    private const KEY_LAST_ACTIVITY_AT = '_auth_last_activity_at';

    private readonly string $dummyHash;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly CredentialStoreInterface $credentials,
        private readonly PasswordHasherInterface $passwords,
        private readonly Throttler $throttler,
        private readonly ClockInterface $clock,
        private readonly string $clientIp,
        private readonly int $idleTimeoutSeconds = 1800,
        private readonly int $absoluteTimeoutSeconds = 43200,
    ) {
        $this->dummyHash = $this->passwords->hash(bin2hex(random_bytes(32)));
    }

    public function attempt(string $id, #[\SensitiveParameter] string $secret): Identity
    {
        $idKey = "id:{$id}";
        $ipKey = "ip:{$this->clientIp}";

        if ($this->throttler->tooManyAttempts($idKey) || $this->throttler->tooManyAttempts($ipKey)) {
            throw new AuthenticationException('Too many attempts. Try again later.');
        }

        $credential = $this->credentials->findByLoginId($id);
        $verified = $this->passwords->verify($secret, $credential === null ? $this->dummyHash : $credential->passwordHash);

        if ($credential === null || !$verified) {
            $this->throttler->recordFailure($idKey);
            $this->throttler->recordFailure($ipKey);
            throw new AuthenticationException('Invalid credentials.');
        }

        $this->throttler->clear($idKey);
        $this->throttler->clear($ipKey);

        if ($this->passwords->needsRehash($credential->passwordHash)) {
            $this->credentials->upgradeHash($credential->identity, $this->passwords->hash($secret));
        }

        $this->session->start();
        $this->session->regenerate();
        $now = $this->clock->now()->getTimestamp();
        $this->session->set(self::KEY_USER_ID, $credential->identity->id());
        $this->session->set(self::KEY_STARTED_AT, $now);
        $this->session->set(self::KEY_LAST_ACTIVITY_AT, $now);

        return $credential->identity;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function user(): ?Identity
    {
        if (!$this->session->has(self::KEY_USER_ID)) {
            return null;
        }

        $now = $this->clock->now()->getTimestamp();
        /** @var int $startedAt */
        $startedAt = $this->session->get(self::KEY_STARTED_AT, 0);
        /** @var int $lastActivity */
        $lastActivity = $this->session->get(self::KEY_LAST_ACTIVITY_AT, 0);

        if ($now - $startedAt > $this->absoluteTimeoutSeconds || $now - $lastActivity > $this->idleTimeoutSeconds) {
            $this->logout();
            return null;
        }

        $this->session->set(self::KEY_LAST_ACTIVITY_AT, $now);

        /** @var int|string $id */
        $id = $this->session->get(self::KEY_USER_ID);
        return $this->credentials->findById($id);
    }

    public function logout(): void
    {
        $this->session->remove(self::KEY_USER_ID);
        $this->session->remove(self::KEY_STARTED_AT);
        $this->session->remove(self::KEY_LAST_ACTIVITY_AT);
        $this->session->regenerate();
    }
}
