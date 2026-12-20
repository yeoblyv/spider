<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Crypto;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Config\InvalidConfigurationException;
use Spider\Security\Crypto\KeyRingFactory;

final class KeyRingFactoryTest extends TestCase
{
    private static function key(string $fill): string
    {
        return base64_encode(str_repeat($fill, 32));
    }

    public function test_the_current_key_is_decoded_with_or_without_the_prefix(): void
    {
        $plain = KeyRingFactory::fromEnvironmentValues(self::key('a'));
        $prefixed = KeyRingFactory::fromEnvironmentValues('base64:' . self::key('a'));

        self::assertSame(str_repeat('a', 32), $plain->currentKey());
        self::assertSame($plain->currentVersion(), $prefixed->currentVersion());
    }

    public function test_previous_keys_join_the_ring_behind_the_current_one(): void
    {
        $ring = KeyRingFactory::fromEnvironmentValues(self::key('b'), ' ' . self::key('a') . ' , base64:' . self::key('c') . ',');

        self::assertCount(3, $ring->versions());
        self::assertSame($ring->currentVersion(), $ring->versions()[0]);
        self::assertSame(str_repeat('b', 32), $ring->currentKey());
    }

    public function test_a_key_keeps_its_version_when_it_moves_to_previous_keys(): void
    {
        $before = KeyRingFactory::fromEnvironmentValues(self::key('a'));
        $after = KeyRingFactory::fromEnvironmentValues(self::key('b'), self::key('a'));

        self::assertTrue($after->has($before->currentVersion()));
        self::assertSame(str_repeat('a', 32), $after->key($before->currentVersion()));
        self::assertSame(KeyRingFactory::versionOf(str_repeat('a', 32)), $before->currentVersion());
        self::assertGreaterThan(0, $before->currentVersion());
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function invalidKeys(): iterable
    {
        yield 'empty APP_KEY' => ['', '', 'APP_KEY'];
        yield 'prefix only' => ['base64:', '', 'APP_KEY'];
        yield 'not base64' => ['secret-text-that-is-not-base64!', '', 'APP_KEY'];
        yield '16-byte APP_KEY' => [base64_encode(str_repeat('s', 16)), '', 'APP_KEY'];
        yield 'short previous key' => [base64_encode(str_repeat('a', 32)), base64_encode('short-previous'), 'APP_PREVIOUS_KEYS'];
        yield 'duplicate previous key' => [base64_encode(str_repeat('a', 32)), base64_encode(str_repeat('a', 32)), 'APP_PREVIOUS_KEYS'];
    }

    #[DataProvider('invalidKeys')]
    public function test_invalid_keys_are_rejected_without_echoing_them(string $appKey, string $previous, string $variable): void
    {
        try {
            KeyRingFactory::fromEnvironmentValues($appKey, $previous);
            self::fail('The keys should have been rejected.');
        } catch (InvalidConfigurationException $e) {
            self::assertStringStartsWith($variable, $e->getMessage());
            foreach ([$appKey, $previous] as $value) {
                if (strlen($value) > 8) {
                    self::assertStringNotContainsString($value, $e->getMessage());
                }
            }
        }
    }

    public function test_decode_key_names_the_variable(): void
    {
        self::assertSame(str_repeat('p', 32), KeyRingFactory::decodeKey('APP_PEPPER', self::key('p')));

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('APP_PEPPER must be a base64-encoded key of at least 32 bytes.');
        KeyRingFactory::decodeKey('APP_PEPPER', '');
    }
}
