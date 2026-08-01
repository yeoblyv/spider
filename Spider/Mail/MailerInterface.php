<?php

declare(strict_types=1);

namespace Spider\Mail;

interface MailerInterface
{
    /** @throws \RuntimeException When the mailer's transport rejects or fails to deliver the message. */
    public function send(Email $email): void;
}
