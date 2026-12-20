<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

use Psr\Clock\ClockInterface;
use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Observability\Alerting\NullAlertNotifier;

/**
 * Exponential-backoff throttling (docs/auth-toolkit-spec.md §4): the first
 * $freeAttempts failures are unthrottled, then each further failure roughly
 * doubles the wait before another attempt is allowed, capped at
 * $maxDelaySeconds — one mechanism that is simultaneously the required
 * throttling and, once the delay saturates at its cap, an effective lockout.
 */
final class Throttler
{
    private readonly AlertNotifierInterface $alerts;

    public function __construct(
        private readonly ThrottleStoreInterface $store,
        private readonly ClockInterface $clock,
        private readonly int $freeAttempts = 3,
        private readonly int $baseDelaySeconds = 1,
        private readonly int $maxDelaySeconds = 900,
        ?AlertNotifierInterface $alerts = null,
    ) {
        $this->alerts = $alerts ?? new NullAlertNotifier();
    }

    public function tooManyAttempts(string $key): bool
    {
        $state = $this->store->get($key);
        if ($state === null) {
            return false;
        }

        return $this->clock->now() < $this->lockedUntil($state);
    }

    /** Seconds until $key is allowed to attempt again; 0 if it already can. */
    public function retryAfter(string $key): int
    {
        $state = $this->store->get($key);
        if ($state === null) {
            return 0;
        }

        return max(0, $this->lockedUntil($state)->getTimestamp() - $this->clock->now()->getTimestamp());
    }

    public function recordFailure(string $key): void
    {
        $state = $this->store->increment($key, $this->clock->now());

        // Fires exactly once per lockout episode — on the attempt that
        // first crosses the threshold — rather than on every subsequent
        // failed attempt while still locked, so a sustained brute-force
        // run doesn't spam one alert per request.
        if ($state->attempts === $this->freeAttempts + 1) {
            // Only the kind of key reaches the alert ("id", "ip", ...), never
            // the key itself: it holds a login id or a client address.
            $this->alerts->alert(
                'Login throttle lockout',
                AlertSeverity::Warning,
                ['key_type' => explode(':', $key, 2)[0], 'attempts' => $state->attempts]
            );
        }
    }

    public function clear(string $key): void
    {
        $this->store->clear($key);
    }

    private function lockedUntil(ThrottleState $state): \DateTimeImmutable
    {
        $overage = max(0, $state->attempts - $this->freeAttempts);
        if ($overage === 0) {
            return $state->lastAttemptAt;
        }

        $delaySeconds = min($this->maxDelaySeconds, $this->baseDelaySeconds * 2 ** ($overage - 1));
        return $state->lastAttemptAt->modify("+{$delaySeconds} seconds");
    }
}
