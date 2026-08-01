<?php

declare(strict_types=1);

namespace Tests\Unit\Queue;

use PHPUnit\Framework\TestCase;
use Spider\Queue\RetryPolicy;

final class RetryPolicyTest extends TestCase
{
    public function test_has_attempts_left_is_true_below_the_maximum(): void
    {
        $policy = new RetryPolicy(maxAttempts: 3);

        self::assertTrue($policy->hasAttemptsLeft(2));
    }

    public function test_has_attempts_left_is_false_at_the_maximum(): void
    {
        $policy = new RetryPolicy(maxAttempts: 3);

        self::assertFalse($policy->hasAttemptsLeft(3));
    }

    public function test_delay_doubles_with_each_attempt(): void
    {
        $policy = new RetryPolicy(baseDelaySeconds: 10);

        self::assertSame(10, $policy->nextAttemptDelaySeconds(1));
        self::assertSame(20, $policy->nextAttemptDelaySeconds(2));
        self::assertSame(40, $policy->nextAttemptDelaySeconds(3));
    }

    public function test_delay_for_a_zero_or_negative_attempt_count_is_the_base_delay(): void
    {
        $policy = new RetryPolicy(baseDelaySeconds: 10);

        self::assertSame(10, $policy->nextAttemptDelaySeconds(0));
    }
}
