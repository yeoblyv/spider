<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Spider\Cache\InvalidArgumentException;

/** Behavior every PSR-16 backend must share; concrete backends extend this and add their own TTL/expiry tests. */
abstract class SimpleCacheContractTestCase extends TestCase
{
    abstract protected function cache(): CacheInterface;

    public function test_a_missing_key_returns_the_default(): void
    {
        self::assertSame('default', $this->cache()->get('missing', 'default'));
    }

    public function test_set_then_get_round_trips(): void
    {
        $cache = $this->cache();
        $cache->set('key', 'value');

        self::assertSame('value', $cache->get('key'));
    }

    public function test_set_accepts_non_scalar_values(): void
    {
        $cache = $this->cache();
        $cache->set('key', ['a' => 1, 'b' => [2, 3]]);

        self::assertSame(['a' => 1, 'b' => [2, 3]], $cache->get('key'));
    }

    public function test_delete_removes_a_key(): void
    {
        $cache = $this->cache();
        $cache->set('key', 'value');

        $cache->delete('key');

        self::assertNull($cache->get('key'));
    }

    public function test_has_reflects_presence(): void
    {
        $cache = $this->cache();

        self::assertFalse($cache->has('key'));
        $cache->set('key', 'value');
        self::assertTrue($cache->has('key'));
    }

    public function test_clear_removes_everything(): void
    {
        $cache = $this->cache();
        $cache->set('a', 1);
        $cache->set('b', 2);

        $cache->clear();

        self::assertFalse($cache->has('a'));
        self::assertFalse($cache->has('b'));
    }

    public function test_get_multiple_returns_a_default_for_missing_keys(): void
    {
        $cache = $this->cache();
        $cache->set('a', 1);

        $result = $this->toArray($cache->getMultiple(['a', 'b'], 'default'));

        self::assertSame(['a' => 1, 'b' => 'default'], $result);
    }

    public function test_set_multiple_stores_every_pair(): void
    {
        $cache = $this->cache();

        $cache->setMultiple(['a' => 1, 'b' => 2]);

        self::assertSame(1, $cache->get('a'));
        self::assertSame(2, $cache->get('b'));
    }

    public function test_delete_multiple_removes_every_key(): void
    {
        $cache = $this->cache();
        $cache->setMultiple(['a' => 1, 'b' => 2]);

        $cache->deleteMultiple(['a', 'b']);

        self::assertFalse($cache->has('a'));
        self::assertFalse($cache->has('b'));
    }

    public function test_an_empty_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cache()->get('');
    }

    /** @dataProvider reservedCharacters */
    public function test_a_key_with_a_psr16_reserved_character_is_rejected(string $char): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cache()->get("key{$char}name");
    }

    /** @return list<list<string>> */
    public static function reservedCharacters(): array
    {
        return [['{'], ['}'], ['('], [')'], ['/'], ['\\'], ['@'], [':']];
    }

    /**
     * @param iterable<string, mixed> $iterable
     * @return array<string, mixed>
     */
    private function toArray(iterable $iterable): array
    {
        $result = [];
        foreach ($iterable as $key => $value) {
            $result[$key] = $value;
        }

        return $result;
    }
}
