<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Http\TrustedProxies;

final class TrustedProxiesTest extends TestCase
{
    /** @return iterable<string, array{string, string, bool}> */
    public static function membership(): iterable
    {
        yield 'IPv4 in range' => ['10.0.0.0/8', '10.255.1.2', true];
        yield 'IPv4 outside range' => ['10.0.0.0/8', '11.0.0.1', false];
        yield 'odd prefix inside' => ['192.0.2.128/25', '192.0.2.200', true];
        yield 'odd prefix outside' => ['192.0.2.128/25', '192.0.2.100', false];
        yield 'single IPv4' => ['192.0.2.10', '192.0.2.10', true];
        yield 'single IPv4 neighbour' => ['192.0.2.10', '192.0.2.11', false];
        yield 'IPv6 range' => ['2001:db8::/32', '2001:db8:1::5', true];
        yield 'IPv6 outside' => ['2001:db8::/32', '2001:db9::5', false];
        yield 'IPv4-mapped peer' => ['10.0.0.0/8', '::ffff:10.0.0.1', true];
        yield 'IPv6 does not match IPv4 range' => ['10.0.0.0/8', '::a00:1', false];
        yield 'not an address' => ['10.0.0.0/8', 'bogus', false];
        yield 'several entries' => [' 192.0.2.10 , 10.0.0.0/8 ,', '10.0.0.3', true];
    }

    #[DataProvider('membership')]
    public function test_contains(string $list, string $ip, bool $expected): void
    {
        self::assertSame($expected, TrustedProxies::fromString($list)->contains($ip));
    }

    public function test_an_empty_list_trusts_nobody(): void
    {
        self::assertTrue(TrustedProxies::fromString(' , ')->isEmpty());
        self::assertFalse(TrustedProxies::none()->contains('127.0.0.1'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidLists(): iterable
    {
        yield 'not an address' => ['10.0.0.1, proxy.internal', 'TRUSTED_PROXIES entry 2 is not an IP address or CIDR range.'];
        yield 'IPv4 prefix too long' => ['10.0.0.0/33', 'TRUSTED_PROXIES entry 1 has an invalid prefix length.'];
        yield 'empty prefix' => ['10.0.0.0/', 'TRUSTED_PROXIES entry 1 has an invalid prefix length.'];
        yield 'IPv4 wildcard' => ['0.0.0.0/0', 'TRUSTED_PROXIES entry 1 would trust every address.'];
        yield 'IPv6 wildcard' => ['::/0', 'TRUSTED_PROXIES entry 1 would trust every address.'];
    }

    #[DataProvider('invalidLists')]
    public function test_invalid_entries_are_rejected_by_position(string $list, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        TrustedProxies::fromString($list);
    }

    public function test_normalize_reduces_mapped_addresses(): void
    {
        self::assertSame('10.0.0.1', TrustedProxies::normalize('::ffff:10.0.0.1'));
        self::assertSame('2001:db8::1', TrustedProxies::normalize('2001:0db8:0000::1'));
        self::assertNull(TrustedProxies::normalize('not-an-ip'));
    }
}
