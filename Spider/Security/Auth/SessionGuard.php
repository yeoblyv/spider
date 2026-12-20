<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Psr\Clock\ClockInterface;
use Spider\Http\Session\SessionInterface;
use Spider\Security\Audit\AuditLoggerInterface;
use Spider\Security\Audit\NullAuditLogger;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Csrf\CsrfTokenManager;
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

    private readonly AuditLoggerInterface $audit;
    private readonly Throttler $accountThrottler;
    private readonly Throttler $ipThrottler;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly CredentialStoreInterface $credentials,
        private readonly PasswordHasherInterface $passwords,
        private readonly Throttler $throttler,
        private readonly ClockInterface $clock,
        private readonly string $clientIp,
        private readonly int $idleTimeoutSeconds = 1800,
        private readonly int $absoluteTimeoutSeconds = 43200,
        ?AuditLoggerInterface $audit = null,
        private readonly ?CsrfTokenManager $csrf = null,
        int $accountFreeAttempts = 50,
        int $ipFreeAttempts = 20,
    ) {
        $this->audit = $audit ?? new NullAuditLogger();
        $this->accountThrottler = $throttler->withFreeAttempts($accountFreeAttempts);
        $this->ipThrottler = $throttler->withFreeAttempts($ipFreeAttempts);
    }

    /**
     * Throttling uses three keys. Per account and client address (the guard's
     * throttler budget) slows guessing at one account from one place without
     * locking its owner out elsewhere; per account across all addresses
     * ($accountFreeAttempts) caps distributed guessing; per address
     * ($ipFreeAttempts) caps one source spraying many accounts. The account
     * is the SHA-256 of the trimmed, lower-cased login id, so case variants
     * share a budget and no login id is stored in the throttle table.
     * Account keys are counted before the password is checked, so parallel
     * attempts cannot slip past the budget; the address key counts failures
     * only and is never cleared by a successful login.
     */
    public function attempt(string $id, #[\SensitiveParameter] string $secret): Identity
    {
        $account = hash('sha256', mb_strtolower(trim($id)));
        $pairKey = "acct:{$account}|ip:{$this->clientIp}";
        $accountKey = "acct:{$account}";
        $ipKey = "ip:{$this->clientIp}";

        if (
            $this->ipThrottler->tooManyAttempts($ipKey)
            || !$this->throttler->reserve($pairKey)
            || !$this->accountThrottler->reserve($accountKey)
        ) {
            $this->audit->log('auth.login.failed', null, 'session', ['reason' => 'throttled', 'client_ip' => $this->clientIp]);
            throw new AuthenticationException('Too many attempts. Try again later.');
        }

        $credential = $this->credentials->findByLoginId($id);
        // An unknown login is checked against a hash that matches nothing but
        // costs as much to verify as a real one, so timing does not reveal
        // whether the account exists.
        $verified = $this->passwords->verify($secret, $credential === null ? $this->passwords->dummyHash() : $credential->passwordHash)
            && $credential !== null;

        if ($credential === null || !$verified) {
            $this->ipThrottler->recordFailure($ipKey);
            // The submitted login id is never recorded: for an unknown id it
            // could be a mistyped password.
            $this->audit->log('auth.login.failed', $credential?->identity, 'session', ['reason' => 'invalid_credentials', 'client_ip' => $this->clientIp]);
            throw new AuthenticationException('Invalid credentials.');
        }

        $this->throttler->clear($pairKey);
        $this->accountThrottler->clear($accountKey);

        if ($this->passwords->needsRehash($credential->passwordHash)) {
            $this->credentials->upgradeHash($credential->identity, $this->passwords->hash($secret));
        }

        $this->session->start();
        $this->session->regenerate();
        $this->csrf?->rotate();
        $now = $this->clock->now()->getTimestamp();
        $this->session->set(self::KEY_USER_ID, $credential->identity->id());
        $this->session->set(self::KEY_STARTED_AT, $now);
        $this->session->set(self::KEY_LAST_ACTIVITY_AT, $now);
        $this->audit->log('auth.login.succeeded', $credential->identity, 'session', ['client_ip' => $this->clientIp]);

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
            $this->endSession('expired');
            return null;
        }

        $this->session->set(self::KEY_LAST_ACTIVITY_AT, $now);

        /** @var int|string $id */
        $id = $this->session->get(self::KEY_USER_ID);
        return $this->credentials->findById($id);
    }

    public function logout(): void
    {
        $this->endSession('requested');
    }

    private function endSession(string $reason): void
    {
        if ($this->session->has(self::KEY_USER_ID)) {
            /** @var int|string $id */
            $id = $this->session->get(self::KEY_USER_ID);
            $this->audit->log('auth.logout', $this->credentials->findById($id), 'session', ['reason' => $reason, 'client_ip' => $this->clientIp]);
        }
        $this->session->remove(self::KEY_USER_ID);
        $this->session->remove(self::KEY_STARTED_AT);
        $this->session->remove(self::KEY_LAST_ACTIVITY_AT);
        $this->session->regenerate();
        $this->csrf?->rotate();
    }
}
