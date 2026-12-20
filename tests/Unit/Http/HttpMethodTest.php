<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Spider\Http\HttpMethod;

final class HttpMethodTest extends TestCase
{
    public function test_any_keeps_its_cached_value_and_leaves_out_head_and_options(): void
    {
        self::assertSame(0b11111, HttpMethod::ANY);
        self::assertSame(0, HttpMethod::ANY & (HttpMethod::HEAD | HttpMethod::OPTIONS));
    }

    public function test_every_method_has_its_own_flag(): void
    {
        $flags = [HttpMethod::GET, HttpMethod::POST, HttpMethod::PUT, HttpMethod::DELETE, HttpMethod::PATCH, HttpMethod::HEAD, HttpMethod::OPTIONS];

        self::assertSame(127, array_sum($flags));
        self::assertSame(127, array_reduce($flags, static fn (int $carry, int $flag): int => $carry | $flag, 0));
    }

    public function test_from_name_maps_upper_case_names_to_flags(): void
    {
        self::assertSame(HttpMethod::HEAD, HttpMethod::fromName('HEAD'));
        self::assertSame(HttpMethod::OPTIONS, HttpMethod::fromName('OPTIONS'));
        self::assertSame(0, HttpMethod::fromName('get'));
        self::assertSame(0, HttpMethod::fromName('TRACE'));
    }

    public function test_names_lists_the_set_flags_in_declaration_order(): void
    {
        self::assertSame(['GET', 'POST', 'PUT', 'DELETE', 'PATCH'], HttpMethod::names(HttpMethod::ANY));
        self::assertSame(['GET', 'HEAD', 'OPTIONS'], HttpMethod::names(HttpMethod::OPTIONS | HttpMethod::HEAD | HttpMethod::GET));
        self::assertSame([], HttpMethod::names(0));
    }
}
