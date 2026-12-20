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
        private readonly int $decaySeconds = 3600,
    ) {
        $this->alerts = $alerts ?? new NullAlertNotifier();
    }

    /**
     * The same throttler with a different free budget, for a second kind of
     * key (per account, per address) sharing the store and the delays.
     *
     * @since 1.0.0
     */
    public function withFreeAttempts(int $freeAttempts): self
    {
        return new self(
            $this->store,
            $this->clock,
            $freeAttempts,
            $this->baseDelaySeconds,
            $this->maxDelaySeconds,
            $this->alerts,
            $this->decaySeconds,
        );
    }

    public function tooManyAttempts(string $key): bool
    {
        $state = $this->state($key);
        if ($state === null) {
            return false;
        }

        return $this->clock->now() < $this->lockedUntil($state);
    }

    /** Seconds until $key is allowed to attempt again; 0 if it already can. */
    public function retryAfter(string $key): int
    {
        $state = $this->state($key);
        if ($state === null) {
            return 0;
        }

        return max(0, $this->lockedUntil($state)->getTimestamp() - $this->clock->now()->getTimestamp());
    }

    /**
     * Counts an attempt before it is checked, and says whether it may go
     * ahead. Reserving first means parallel attempts cannot all slip in
     * before any failure is recorded: with an atomic store increment, each
     * one gets its own count. An attempt past the free budget is allowed only
     * when it is the one attempt the elapsed delay permits, that is, when no
     * other attempt was counted between looking and counting.
     *
     * @since 1.0.0
     */
    public function reserve(string $key): bool
    {
        $observed = $this->state($key);
        if ($observed !== null && $this->clock->now() < $this->lockedUntil($observed)) {
            return false;
        }

        $state = $this->increment($key);

        return $state->attempts <= $this->freeAttempts || $state->attempts === ($observed === null ? 0 : $observed->attempts) + 1;
    }

    public function recordFailure(string $key): void
    {
        $this->increment($key);
    }

    public function clear(string $key): void
    {
        $this->store->clear($key);
    }

    /** The state of $key, or null when it has none or its last failure is older than the decay period. */
    private function state(string $key): ?ThrottleState
    {
        $state = $this->store->get($key);
        if ($state === null || $this->isStale($state)) {
            return null;
        }

        return $state;
    }

    private function isStale(ThrottleState $state): bool
    {
        return $state->lastAttemptAt->modify("+{$this->decaySeconds} seconds") <= $this->clock->now();
    }

    private function increment(string $key): ThrottleState
    {
        $stored = $this->store->get($key);
        if ($stored !== null && $this->isStale($stored)) {
            // Failures forgotten by the decay start over at one.
            $this->store->clear($key);
        }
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

        return $state;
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
