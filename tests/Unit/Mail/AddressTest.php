<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use PHPUnit\Framework\TestCase;
use Spider\Mail\Address;

final class AddressTest extends TestCase
{
    public function test_it_holds_an_email_and_an_optional_name(): void
    {
        $address = new Address('a@example.com', 'Ada');

        self::assertSame('a@example.com', $address->email);
        self::assertSame('Ada', $address->name);
    }

    public function test_a_crlf_in_the_email_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Address("a@example.com\r\nBcc: attacker@evil.com");
    }

    public function test_a_crlf_in_the_name_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Address('a@example.com', "Ada\r\nBcc: attacker@evil.com");
    }
}
