<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Auth\Mfa;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\Mfa\MfaRequiredException;
use Tests\Fixtures\Security\Auth\TestIdentity;

final class MfaRequiredExceptionTest extends TestCase
{
    public function test_it_stores_and_returns_the_identity(): void
    {
        $identity = new TestIdentity(456);
        $exception = new MfaRequiredException($identity, 'MFA needed');

        self::assertSame($identity, $exception->getIdentity());
        self::assertSame('MFA needed', $exception->getMessage());
    }

    public function test_the_default_message_states_mfa_is_required(): void
    {
        $exception = new MfaRequiredException(new TestIdentity());

        self::assertSame('Multi-factor authentication required.', $exception->getMessage());
    }
}
