<?php

declare(strict_types=1);

namespace Tests\Unit\Mail\Smtp;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Mail\Address;
use Spider\Mail\Email;
use Spider\Mail\Smtp\SmtpEncryption;
use Spider\Mail\Smtp\SmtpException;
use Spider\Mail\Smtp\SmtpMailer;
use Tests\Fixtures\Mail\SpySmtpConnection;

final class SmtpMailerTest extends TestCase
{
    public function test_a_plain_text_email_is_sent_with_the_correct_command_sequence(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '354 End data with <CR><LF>.<CR><LF>',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 25, SmtpEncryption::None);

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Hello world'
        ));

        self::assertSame('mail.example.com', $connection->connectedHost);
        self::assertSame(25, $connection->connectedPort);
        self::assertFalse($connection->connectedUseTls);

        $written = $connection->written();
        self::assertSame('EHLO localhost' . "\r\n", $written[0]);
        self::assertSame('MAIL FROM:<from@example.com>' . "\r\n", $written[1]);
        self::assertSame('RCPT TO:<to@example.com>' . "\r\n", $written[2]);
        self::assertSame('DATA' . "\r\n", $written[3]);
        self::assertStringContainsString('Subject: Hello', $written[4]);
        self::assertStringContainsString('From: <from@example.com>', $written[4]);
        self::assertStringContainsString('To: <to@example.com>', $written[4]);
        self::assertStringContainsString('Content-Type: text/plain; charset=UTF-8', $written[4]);
        self::assertStringContainsString('Content-Transfer-Encoding: base64', $written[4]);
        self::assertStringContainsString(base64_encode('Hello world'), $written[4]);
        self::assertStringEndsWith(".\r\n", $written[4]);
        self::assertSame('QUIT' . "\r\n", $written[5]);

        self::assertTrue($connection->wasClosed());
    }

    public function test_a_multipart_email_includes_both_a_text_and_an_html_part(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 25, SmtpEncryption::None);

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Plain body',
            htmlBody: '<p>HTML body</p>'
        ));

        $message = $connection->written()[4];

        self::assertStringContainsString('Content-Type: multipart/alternative; boundary="', $message);
        self::assertStringContainsString('Content-Type: text/plain; charset=UTF-8', $message);
        self::assertStringContainsString('Content-Type: text/html; charset=UTF-8', $message);
        self::assertStringContainsString(base64_encode('Plain body'), $message);
        self::assertStringContainsString(base64_encode('<p>HTML body</p>'), $message);
    }

    public function test_a_non_ascii_subject_and_display_name_are_rfc2047_encoded(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 25, SmtpEncryption::None);

        $mailer->send(new Email(
            new Address('from@example.com', 'Иван'),
            [new Address('to@example.com')],
            'Привет',
            textBody: 'Body'
        ));

        $message = $connection->written()[4];

        self::assertStringContainsString('Subject: =?UTF-8?B?' . base64_encode('Привет') . '?=', $message);
        self::assertStringContainsString('From: =?UTF-8?B?' . base64_encode('Иван') . '?= <from@example.com>', $message);
    }

    public function test_cc_and_bcc_are_rcptd_but_only_cc_appears_in_the_message_headers(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 25, SmtpEncryption::None);

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body',
            cc: [new Address('cc@example.com')],
            bcc: [new Address('bcc@example.com')]
        ));

        $written = $connection->written();

        self::assertSame('RCPT TO:<to@example.com>' . "\r\n", $written[2]);
        self::assertSame('RCPT TO:<cc@example.com>' . "\r\n", $written[3]);
        self::assertSame('RCPT TO:<bcc@example.com>' . "\r\n", $written[4]);
        self::assertStringContainsString('Cc: <cc@example.com>', $written[6]);
        self::assertStringNotContainsString('bcc@example.com', $written[6]);
    }

    public function test_starttls_upgrades_the_connection_and_re_negotiates_ehlo(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '220 Go ahead',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 587, SmtpEncryption::StartTls);

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body'
        ));

        $written = $connection->written();

        self::assertSame('EHLO localhost' . "\r\n", $written[0]);
        self::assertSame('STARTTLS' . "\r\n", $written[1]);
        self::assertTrue($connection->cryptoWasEnabled());
        self::assertSame('EHLO localhost' . "\r\n", $written[2]);
    }

    public function test_implicit_tls_connects_with_use_tls(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 465, SmtpEncryption::Tls);

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body'
        ));

        self::assertTrue($connection->connectedUseTls);
    }

    public function test_auth_login_sends_base64_encoded_credentials(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '334 VXNlcm5hbWU6',
            '334 UGFzc3dvcmQ6',
            '235 Authenticated',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 465, SmtpEncryption::Tls, username: 'user', password: 'pass');

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body'
        ));

        $written = $connection->written();

        self::assertTrue($connection->connectedUseTls);
        self::assertSame('AUTH LOGIN' . "\r\n", $written[1]);
        self::assertSame(base64_encode('user') . "\r\n", $written[2]);
        self::assertSame(base64_encode('pass') . "\r\n", $written[3]);
    }

    public function test_starttls_is_the_default_encryption(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '220 Go ahead',
            '250 mail.example.com',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 587);

        $mailer->send($this->email());

        self::assertFalse($connection->connectedUseTls);
        self::assertSame('STARTTLS' . "\r\n", $connection->written()[1]);
        self::assertTrue($connection->cryptoWasEnabled());
    }

    public function test_credentials_are_sent_only_after_the_starttls_upgrade(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '220 Go ahead',
            '250 mail.example.com',
            '334 VXNlcm5hbWU6',
            '334 UGFzc3dvcmQ6',
            '235 Authenticated',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 587, username: 'user', password: 'pass');

        $mailer->send($this->email());

        $events = $connection->events();
        $upgrade = array_search('enableCrypto', $events, true);
        $auth = array_search('write AUTH LOGIN' . "\r\n", $events, true);
        self::assertIsInt($upgrade);
        self::assertIsInt($auth);
        self::assertLessThan($auth, $upgrade);
    }

    public function test_a_server_that_refuses_starttls_gets_no_credentials_and_no_message(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '454 TLS not available',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 587, username: 'user', password: 'pass');

        try {
            $mailer->send($this->email());
            self::fail('Expected an SmtpException.');
        } catch (SmtpException $e) {
            self::assertStringContainsString('454', $e->getMessage());
        }

        self::assertFalse($connection->cryptoWasEnabled());
        self::assertSame(['EHLO localhost' . "\r\n", 'STARTTLS' . "\r\n"], $connection->written());
        self::assertTrue($connection->wasClosed());
    }

    public function test_credentials_are_never_sent_without_tls_to_a_remote_host(): void
    {
        $connection = new SpySmtpConnection([
            '220 smtp.example.com ESMTP',
            '250 smtp.example.com',
            '334 VXNlcm5hbWU6',
            '334 UGFzc3dvcmQ6',
            '235 Authenticated',
        ]);
        $mailer = new SmtpMailer($connection, 'smtp.example.com', 25, SmtpEncryption::None, username: 'user', password: 'pass');

        try {
            $mailer->send($this->email());
            self::fail('Expected an SmtpException.');
        } catch (SmtpException $e) {
            self::assertSame('Refusing to send SMTP credentials without TLS', $e->getMessage());
        }

        self::assertNull($connection->connectedHost);
        self::assertSame([], $connection->written());
    }

    #[DataProvider('loopbackHosts')]
    public function test_credentials_may_be_sent_without_tls_to_a_loopback_relay(string $host): void
    {
        $connection = new SpySmtpConnection([
            '220 relay ESMTP',
            '250 relay',
            '334 VXNlcm5hbWU6',
            '334 UGFzc3dvcmQ6',
            '235 Authenticated',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, $host, 25, SmtpEncryption::None, username: 'user', password: 'pass');

        $mailer->send($this->email());

        self::assertFalse($connection->connectedUseTls);
        self::assertSame('AUTH LOGIN' . "\r\n", $connection->written()[1]);
    }

    /** @return array<string, array{string}> */
    public static function loopbackHosts(): array
    {
        return [
            'localhost' => ['localhost'],
            'IPv4 loopback' => ['127.0.0.1'],
            'IPv6 loopback' => ['::1'],
            'bracketed IPv6 loopback' => ['[::1]'],
        ];
    }

    public function test_a_plaintext_connection_without_credentials_is_allowed_to_any_host(): void
    {
        $connection = new SpySmtpConnection([
            '220 smtp.example.com ESMTP',
            '250 smtp.example.com',
            '250 OK',
            '250 OK',
            '354 End data',
            '250 OK: queued',
            '221 Bye',
        ]);
        $mailer = new SmtpMailer($connection, 'smtp.example.com', 25, SmtpEncryption::None);

        $mailer->send($this->email());

        self::assertSame('MAIL FROM:<from@example.com>' . "\r\n", $connection->written()[1]);
    }

    public function test_a_rejected_command_throws_and_still_closes_the_connection(): void
    {
        $connection = new SpySmtpConnection([
            '220 mail.example.com ESMTP',
            '250 mail.example.com',
            '250 OK',
            '550 No such user',
        ]);
        $mailer = new SmtpMailer($connection, 'mail.example.com', 25, SmtpEncryption::None);

        try {
            $mailer->send(new Email(
                new Address('from@example.com'),
                [new Address('to@example.com')],
                'Hello',
                textBody: 'Body'
            ));
            self::fail('Expected an SmtpException.');
        } catch (SmtpException $e) {
            self::assertStringContainsString('Expected SMTP 250', $e->getMessage());
            self::assertStringContainsString('550', $e->getMessage());
        }

        self::assertTrue($connection->wasClosed());
    }

    private function email(): Email
    {
        return new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body'
        );
    }
}
