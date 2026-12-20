<?php

declare(strict_types=1);

namespace Tests\Unit\Mail\Smtp;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Mail\Smtp\SmtpEncryption;

final class SmtpEncryptionTest extends TestCase
{
    #[DataProvider('acceptedValues')]
    public function test_an_accepted_value_parses(string $value, SmtpEncryption $expected): void
    {
        self::assertSame($expected, SmtpEncryption::fromString($value));
    }

    /** @return array<string, array{string, SmtpEncryption}> */
    public static function acceptedValues(): array
    {
        return [
            'empty means starttls' => ['', SmtpEncryption::StartTls],
            'whitespace only means starttls' => ['  ', SmtpEncryption::StartTls],
            'starttls' => ['starttls', SmtpEncryption::StartTls],
            'STARTTLS' => ['STARTTLS', SmtpEncryption::StartTls],
            'starttls with spaces' => [' StartTLS ', SmtpEncryption::StartTls],
            'tls is implicit tls' => ['tls', SmtpEncryption::Tls],
            'TLS' => ['TLS', SmtpEncryption::Tls],
            'ssl is implicit tls' => ['ssl', SmtpEncryption::Tls],
            'SSL' => ['SSL', SmtpEncryption::Tls],
            'none' => ['none', SmtpEncryption::None],
            'None' => ['None', SmtpEncryption::None],
        ];
    }

    #[DataProvider('rejectedValues')]
    public function test_any_other_value_is_rejected_without_echoing_it(string $value): void
    {
        try {
            SmtpEncryption::fromString($value);
            self::fail('Expected an InvalidArgumentException.');
        } catch (\InvalidArgumentException $e) {
            self::assertSame('MAIL_ENCRYPTION must be one of: starttls, tls, ssl, none.', $e->getMessage());
        }
    }

    /** @return array<string, array{string}> */
    public static function rejectedValues(): array
    {
        return [
            'typo' => ['tsl'],
            'off' => ['off'],
            'false' => ['false'],
            'start_tls' => ['start_tls'],
            'tls version' => ['tlsv1.2'],
        ];
    }
}
