<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use Spider\Config\ArrayConfig;

final class ArrayConfigTest extends TestCase
{
    public function test_get_returns_a_defined_value(): void
    {
        $config = new ArrayConfig(['key' => 'value']);

        self::assertSame('value', $config->get('key'));
    }

    public function test_has_reflects_presence(): void
    {
        $config = new ArrayConfig(['key' => 'value']);

        self::assertTrue($config->has('key'));
        self::assertFalse($config->has('missing'));
    }

    public function test_get_throws_for_an_undefined_key(): void
    {
        $config = new ArrayConfig([]);

        $this->expectException(\InvalidArgumentException::class);
        $config->get('missing');
    }
}
