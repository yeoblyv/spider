<?php

declare(strict_types=1);

namespace Spider\Mail;

use Psr\Log\LoggerInterface;

/** Writes each message to the application log instead of sending it — a dev-environment drop-in for {@see \Spider\Mail\Smtp\SmtpMailer}, same role as Stage 6's LogSpanExporter for tracing. */
final class LogMailer implements MailerInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function send(Email $email): void
    {
        $this->logger->info('Mail suppressed (LogMailer)', [
            'from' => $this->format($email->from),
            'to' => array_map($this->format(...), $email->to),
            'cc' => array_map($this->format(...), $email->cc),
            'bcc' => array_map($this->format(...), $email->bcc),
            'subject' => $email->subject,
            'text_body' => $email->textBody,
            'html_body' => $email->htmlBody,
        ]);
    }

    private function format(Address $address): string
    {
        return $address->name === null ? $address->email : "{$address->name} <{$address->email}>";
    }
}
