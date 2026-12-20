<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth\Throttle;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Security\Auth\Throttle\Throttler;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Observability\Alerting\SpyAlertNotifier;
use Tests\Fixtures\Security\Auth\Throttle\InMemoryThrottleStore;

final class ThrottlerTest extends TestCase
{
    private InMemoryThrottleStore $store;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->store = new InMemoryThrottleStore();
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    private function throttler(
        ?\DateTimeImmutable $now = null,
        int $freeAttempts = 3,
        int $baseDelaySeconds = 1,
        int $maxDelaySeconds = 900,
        ?AlertNotifierInterface $alerts = null,
    ): Throttler {
        return new Throttler($this->store, new FixedClock($now ?? $this->now), $freeAttempts, $baseDelaySeconds, $maxDelaySeconds, $alerts);
    }

    public function test_an_unknown_key_is_not_throttled(): void
    {
        self::assertFalse($this->throttler()->tooManyAttempts('k'));
        self::assertSame(0, $this->throttler()->retryAfter('k'));
    }

    public function test_attempts_within_the_free_budget_are_not_throttled(): void
    {
        $t = $this->throttler();
        $t->recordFailure('k');
        $t->recordFailure('k');
        $t->recordFailure('k');

        self::assertFalse($t->tooManyAttempts('k'));
    }

    public function test_the_first_attempt_past_the_free_budget_is_throttled(): void
    {
        $t = $this->throttler();
        for ($i = 0; $i < 4; $i++) {
            $t->recordFailure('k');
        }

        self::assertTrue($t->tooManyAttempts('k'));
    }

    public function test_the_delay_doubles_with_each_further_failure(): void
    {
        // freeAttempts=3, baseDelay=1: the 4th failure => 1s, 5th => 2s, 6th => 4s.
        $t = $this->throttler();
        for ($i = 0; $i < 4; $i++) {
            $t->recordFailure('k');
        }
        self::assertSame(1, $t->retryAfter('k'));

        $t->recordFailure('k');
        self::assertSame(2, $t->retryAfter('k'));

        $t->recordFailure('k');
        self::assertSame(4, $t->retryAfter('k'));
    }

    public function test_the_delay_is_capped_at_the_maximum(): void
    {
        $t = $this->throttler(maxDelaySeconds: 5);
        for ($i = 0; $i < 10; $i++) {
            $t->recordFailure('k');
        }

        self::assertSame(5, $t->retryAfter('k'));
    }

    public function test_throttling_expires_once_the_delay_has_elapsed(): void
    {
        $t = $this->throttler();
        for ($i = 0; $i < 4; $i++) {
            $t->recordFailure('k');
        }
        self::assertTrue($t->tooManyAttempts('k'));

        $later = $this->throttler($this->now->modify('+2 seconds'));
        self::assertFalse($later->tooManyAttempts('k'));
    }

    public function test_clear_resets_a_keys_throttle_state(): void
    {
        $t = $this->throttler();
        for ($i = 0; $i < 4; $i++) {
            $t->recordFailure('k');
        }

        $t->clear('k');

        self::assertFalse($t->tooManyAttempts('k'));
    }

    public function test_crossing_into_lockout_fires_exactly_one_alert(): void
    {
        $alerts = new SpyAlertNotifier();
        $t = $this->throttler(alerts: $alerts);

        for ($i = 0; $i < 6; $i++) {
            $t->recordFailure('k');
        }

        $recorded = $alerts->alerts();
        self::assertCount(1, $recorded);
        self::assertSame(AlertSeverity::Warning, $recorded[0]['severity']);
        self::assertSame(4, $recorded[0]['context']['attempts']);
    }

    public function test_attempts_within_the_free_budget_do_not_alert(): void
    {
        $alerts = new SpyAlertNotifier();
        $t = $this->throttler(alerts: $alerts);

        $t->recordFailure('k');
        $t->recordFailure('k');
        $t->recordFailure('k');

        self::assertSame([], $alerts->alerts());
    }

    public function test_different_keys_are_throttled_independently(): void
    {
        $t = $this->throttler();
        for ($i = 0; $i < 4; $i++) {
            $t->recordFailure('id:alice');
        }

        self::assertTrue($t->tooManyAttempts('id:alice'));
        self::assertFalse($t->tooManyAttempts('ip:1.2.3.4'));
    }

    public function test_the_lockout_alert_names_the_key_type_but_never_the_key(): void
    {
        $alerts = new SpyAlertNotifier();
        $t = $this->throttler(alerts: $alerts);

        for ($i = 0; $i < 4; $i++) {
            $t->recordFailure('id:jane@example.com');
        }

        $recorded = $alerts->alerts();
        self::assertSame('Login throttle lockout', $recorded[0]['title']);
        self::assertSame(['key_type' => 'id', 'attempts' => 4], $recorded[0]['context']);
        self::assertStringNotContainsString('jane', (string) json_encode($recorded));
    }
}
