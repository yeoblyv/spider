<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use PHPUnit\Framework\TestCase;
use Spider\Mail\Address;
use Spider\Mail\Email;

final class EmailTest extends TestCase
{
    public function test_envelope_recipients_combines_to_cc_and_bcc(): void
    {
        $to = new Address('to@example.com');
        $cc = new Address('cc@example.com');
        $bcc = new Address('bcc@example.com');

        $email = new Email(new Address('from@example.com'), [$to], 'Hello', textBody: 'Body', cc: [$cc], bcc: [$bcc]);

        self::assertSame([$to, $cc, $bcc], $email->envelopeRecipients());
    }

    public function test_a_crlf_in_the_subject_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Email(new Address('from@example.com'), [new Address('to@example.com')], "Hello\r\nBcc: attacker@evil.com", textBody: 'Body');
    }

    public function test_at_least_one_recipient_is_required(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Email(new Address('from@example.com'), [], 'Hello', textBody: 'Body');
    }

    public function test_at_least_one_body_is_required(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Email(new Address('from@example.com'), [new Address('to@example.com')], 'Hello');
    }
}
