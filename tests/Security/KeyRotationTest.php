<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Security\Auth\Mfa\RecoveryCodeGenerator;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRingFactory;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Token\InMemoryTokenRepository;

/**
 * Rotating APP_KEY must not log everyone out: tokens and recovery codes made
 * under the old key keep working while that key is listed in
 * APP_PREVIOUS_KEYS, and stop working once it is removed.
 */
final class KeyRotationTest extends TestCase
{
    public function test_tokens_and_recovery_codes_survive_a_rotation_until_the_old_key_is_removed(): void
    {
        $keyA = base64_encode(str_repeat('A', 32));
        $keyB = base64_encode(str_repeat('B', 32));
        $repository = new InMemoryTokenRepository();
        $clock = new FixedClock(new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));
        $underA = new Crypto(KeyRingFactory::fromEnvironmentValues($keyA));

        $access = (new TokenService($repository, $underA, $clock))->issue(new TestIdentity('42'));
        $refresh = (new TokenService($repository, $underA, $clock))->issue(new TestIdentity('42'), kind: TokenKind::Refresh);
        $codes = (new RecoveryCodeGenerator($underA))->generate(1);

        // B becomes current; A stays readable as a previous key.
        $rotated = new Crypto(KeyRingFactory::fromEnvironmentValues($keyB, $keyA));
        $tokens = new TokenService($repository, $rotated, $clock);
        self::assertSame('42', $tokens->resolve($access->plaintext)?->subjectId);
        self::assertSame(0, (new RecoveryCodeGenerator($rotated))->verify($codes[0]->plaintext, [$codes[0]->hash]));
        $renewed = $tokens->rotate($refresh->plaintext);
        self::assertStringStartsWith('v' . KeyRingFactory::versionOf(str_repeat('B', 32)) . ':', $rotated->hmac('x'));

        // A removed: what it made stops working; what B made keeps working.
        $onlyB = new Crypto(KeyRingFactory::fromEnvironmentValues($keyB));
        $tokens = new TokenService($repository, $onlyB, $clock);
        self::assertNull($tokens->resolve($access->plaintext));
        self::assertNull((new RecoveryCodeGenerator($onlyB))->verify($codes[0]->plaintext, [$codes[0]->hash]));
        self::assertSame('42', $tokens->resolve($renewed->access->plaintext)?->subjectId);
    }
}
