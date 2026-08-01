<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use PHPUnit\Framework\TestCase;
use Spider\Mail\Address;
use Spider\Mail\Email;
use Spider\Mail\NullMailer;

final class NullMailerTest extends TestCase
{
    public function test_send_does_not_throw_and_has_no_observable_effect(): void
    {
        $mailer = new NullMailer();

        $mailer->send(new Email(
            new Address('from@example.com'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body'
        ));

        $this->expectNotToPerformAssertions();
    }
}
