<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use PHPUnit\Framework\TestCase;
use Spider\Mail\Address;
use Spider\Mail\Email;
use Spider\Mail\LogMailer;
use Tests\Fixtures\Log\InMemoryLogger;

final class LogMailerTest extends TestCase
{
    public function test_it_logs_the_message_instead_of_sending_it(): void
    {
        $logger = new InMemoryLogger();
        $mailer = new LogMailer($logger);

        $mailer->send(new Email(
            new Address('from@example.com', 'Ada'),
            [new Address('to@example.com')],
            'Hello',
            textBody: 'Body'
        ));

        $record = $logger->last();
        self::assertNotNull($record);
        self::assertSame('Mail suppressed (LogMailer)', $record['message']);
        self::assertSame('Ada <from@example.com>', $record['context']['from']);
        self::assertSame(['to@example.com'], $record['context']['to']);
        self::assertSame('Hello', $record['context']['subject']);
        self::assertSame('Body', $record['context']['text_body']);
    }
}
