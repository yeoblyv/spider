<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Crypto;

use PHPUnit\Framework\TestCase;
use Spider\Security\Crypto\KeyRing;

final class KeyRingTest extends TestCase
{
    public function test_current_version_and_key_are_exposed(): void
    {
        $ring = new KeyRing([1 => 'key-one', 2 => 'key-two'], 2);

        self::assertSame(2, $ring->currentVersion());
        self::assertSame('key-two', $ring->currentKey());
    }

    public function test_a_specific_older_version_remains_readable(): void
    {
        $ring = new KeyRing([1 => 'key-one', 2 => 'key-two'], 2);

        self::assertSame('key-one', $ring->key(1));
        self::assertTrue($ring->has(1));
    }

    public function test_it_rejects_an_empty_key_set(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new KeyRing([], 1);
    }

    public function test_it_rejects_a_current_version_absent_from_the_key_set(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new KeyRing([1 => 'key-one'], 2);
    }

    public function test_a_retired_version_throws_when_looked_up(): void
    {
        $ring = new KeyRing([2 => 'key-two'], 2);

        self::assertFalse($ring->has(1));
        $this->expectException(\OutOfRangeException::class);
        $ring->key(1);
    }
}
