<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Csp;

use PHPUnit\Framework\TestCase;
use Spider\Security\Csp\Nonce;

final class NonceTest extends TestCase
{
    public function test_it_returns_the_same_value_on_repeated_calls(): void
    {
        $nonce = new Nonce();

        self::assertSame($nonce->get(), $nonce->get());
    }

    public function test_two_instances_generate_different_values(): void
    {
        self::assertNotSame((new Nonce())->get(), (new Nonce())->get());
    }

    public function test_the_value_is_url_safe_base64_without_padding(): void
    {
        $value = (new Nonce())->get();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $value);
        self::assertStringNotContainsString('=', $value);
    }
}
