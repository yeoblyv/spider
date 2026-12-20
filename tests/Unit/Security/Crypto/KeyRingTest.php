<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Crypto;

use PHPUnit\Framework\TestCase;
use Spider\Security\Crypto\KeyRing;

final class KeyRingTest extends TestCase
{
    private const KEY_ONE = 'key-one-key-one-key-one-key-one!';
    private const KEY_TWO = 'key-two-key-two-key-two-key-two!';
    public function test_current_version_and_key_are_exposed(): void
    {
        $ring = new KeyRing([1 => self::KEY_ONE, 2 => self::KEY_TWO], 2);

        self::assertSame(2, $ring->currentVersion());
        self::assertSame(self::KEY_TWO, $ring->currentKey());
    }

    public function test_a_specific_older_version_remains_readable(): void
    {
        $ring = new KeyRing([1 => self::KEY_ONE, 2 => self::KEY_TWO], 2);

        self::assertSame(self::KEY_ONE, $ring->key(1));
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

        new KeyRing([1 => self::KEY_ONE], 2);
    }

    public function test_a_retired_version_throws_when_looked_up(): void
    {
        $ring = new KeyRing([2 => self::KEY_TWO], 2);

        self::assertFalse($ring->has(1));
        $this->expectException(\OutOfRangeException::class);
        $ring->key(1);
    }

    public function test_a_key_shorter_than_32_bytes_is_rejected_without_echoing_it(): void
    {
        try {
            new KeyRing([1 => 'short-secret'], 1);
            self::fail('A short key must be rejected.');
        } catch (\InvalidArgumentException $e) {
            self::assertSame('Key version 1 is shorter than 32 bytes.', $e->getMessage());
        }
    }

    public function test_a_version_below_one_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new KeyRing([0 => self::KEY_ONE], 0);
    }

    public function test_versions_lists_the_current_version_first_then_newest_to_oldest(): void
    {
        $ring = new KeyRing([3 => self::KEY_ONE, 9 => self::KEY_TWO, 5 => str_repeat('5', 32), 7 => str_repeat('7', 32)], 5);

        self::assertSame([5, 9, 7, 3], $ring->versions());
    }
}
