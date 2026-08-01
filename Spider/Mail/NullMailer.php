<?php

declare(strict_types=1);

namespace Spider\Mail;

/** Discards every message — for tests, or an environment where mail is deliberately disabled. */
final class NullMailer implements MailerInterface
{
    public function send(Email $email): void
    {
    }
}
