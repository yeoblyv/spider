<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Spider\Http\HttpMethod;

final class HttpMethodTest extends TestCase
{
    public function test_method_cases_use_the_http_tokens(): void
    {
        self::assertTrue((new \ReflectionClass(HttpMethod::class))->isEnum());
        self::assertSame(
            ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
            array_map(static fn (HttpMethod $method): string => $method->value, HttpMethod::cases()),
        );
    }

    public function test_request_method_lookup_is_case_insensitive_and_rejects_unknown_methods(): void
    {
        self::assertSame(HttpMethod::GET, HttpMethod::fromRequestMethod('get'));
        self::assertSame(HttpMethod::HEAD, HttpMethod::fromRequestMethod('HEAD'));
        self::assertNull(HttpMethod::fromRequestMethod('TRACE'));
    }
}
