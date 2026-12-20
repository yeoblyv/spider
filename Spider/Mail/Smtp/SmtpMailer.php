<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

use Spider\Mail\Address;
use Spider\Mail\Email;
use Spider\Mail\MailerInterface;

/**
 * A hand-rolled SMTP client (RFC 5321) over a raw socket — no PHPMailer or
 * Symfony Mailer dependency, the same "build the primitive, not the SDK"
 * call made elsewhere in Stage 6/7 (tracing, the queue drivers).
 *
 * Bodies are always base64-encoded (Content-Transfer-Encoding: base64):
 * simpler and safer than quoted-printable over a raw socket, and — since
 * base64's alphabet contains no ".", it also sidesteps DATA's dot-stuffing
 * ambiguity for the body entirely. The full message is still dot-stuffed
 * (RFC 5321 §4.5.2) before sending as a matter of correctness, since a
 * caller-supplied header value is not guaranteed to avoid a leading ".".
 *
 * Subjects and display names containing non-ASCII text are RFC 2047
 * encoded-words (`=?UTF-8?B?...?=`) — as a single word, so this does not
 * implement RFC 2047's 75-character-per-word splitting for very long values.
 */
final class SmtpMailer implements MailerInterface
{
    public function __construct(
        private readonly SmtpConnectionInterface $connection,
        private readonly string $host,
        private readonly int $port,
        private readonly SmtpEncryption $encryption = SmtpEncryption::None,
        private readonly string $heloDomain = 'localhost',
        private readonly ?string $username = null,
        #[\SensitiveParameter]
        private readonly ?string $password = null,
        private readonly float $timeoutSeconds = 10.0,
    ) {
    }

    public function send(Email $email): void
    {
        $this->connection->connect($this->host, $this->port, $this->timeoutSeconds, $this->encryption === SmtpEncryption::Tls);

        try {
            $this->expect(220);
            $this->ehlo();

            if ($this->encryption === SmtpEncryption::StartTls) {
                $this->command('STARTTLS', 220);
                $this->connection->enableCrypto();
                $this->ehlo();
            }

            if ($this->username !== null) {
                $this->authenticate();
            }

            $this->command("MAIL FROM:<{$email->from->email}>", 250);
            foreach ($email->envelopeRecipients() as $recipient) {
                $this->command("RCPT TO:<{$recipient->email}>", 250);
            }

            $this->command('DATA', 354);
            $this->connection->write($this->dotStuff($this->buildMessage($email)) . ".\r\n");
            $this->expect(250);

            $this->command('QUIT', 221);
        } finally {
            $this->connection->close();
        }
    }

    private function ehlo(): void
    {
        $this->command("EHLO {$this->heloDomain}", 250);
    }

    private function authenticate(): void
    {
        $this->command('AUTH LOGIN', 334);
        $this->command(base64_encode((string)$this->username), 334);
        $this->command(base64_encode((string)$this->password), 235);
    }

    private function command(string $line, int $expectedCode): void
    {
        $this->connection->write($line . "\r\n");
        $this->expect($expectedCode);
    }

    private function expect(int $expectedCode): void
    {
        $lines = [];
        do {
            $line = $this->connection->readLine();
            $lines[] = $line;
            $isFinal = !isset($line[3]) || $line[3] !== '-';
        } while (!$isFinal);

        $code = (int)substr($lines[0], 0, 3);
        if ($code !== $expectedCode) {
            throw new SmtpException("Expected SMTP {$expectedCode}, got: " . implode(' | ', $lines));
        }
    }

    private function buildMessage(Email $email): string
    {
        $headers = [
            'Date: ' . (new \DateTimeImmutable())->format(\DateTimeInterface::RFC2822),
            'From: ' . $this->formatAddress($email->from),
            'To: ' . $this->formatAddressList($email->to),
        ];

        if ($email->cc !== []) {
            $headers[] = 'Cc: ' . $this->formatAddressList($email->cc);
        }
        if ($email->replyTo !== null) {
            $headers[] = 'Reply-To: ' . $this->formatAddress($email->replyTo);
        }

        $headers[] = 'Subject: ' . $this->encodeHeaderValue($email->subject);
        $headers[] = 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $this->heloDomain . '>';
        $headers[] = 'MIME-Version: 1.0';

        if ($email->textBody !== null && $email->htmlBody !== null) {
            $boundary = 'spider_' . bin2hex(random_bytes(16));
            $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";

            $body = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . $this->encodeBody($email->textBody)
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . $this->encodeBody($email->htmlBody)
                . "--{$boundary}--\r\n";
        } else {
            $content = $email->htmlBody ?? $email->textBody ?? '';
            $headers[] = 'Content-Type: ' . ($email->htmlBody !== null ? 'text/html' : 'text/plain') . '; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = $this->encodeBody($content);
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function encodeBody(string $content): string
    {
        return chunk_split(base64_encode($content), 76, "\r\n");
    }

    private function dotStuff(string $message): string
    {
        $lines = explode("\r\n", $message);
        foreach ($lines as &$line) {
            if (str_starts_with($line, '.')) {
                $line = '.' . $line;
            }
        }
        unset($line);

        return implode("\r\n", $lines);
    }

    private function formatAddress(Address $address): string
    {
        if ($address->name === null) {
            return "<{$address->email}>";
        }

        return $this->encodeHeaderValue($address->name) . " <{$address->email}>";
    }

    /** @param list<Address> $addresses */
    private function formatAddressList(array $addresses): string
    {
        return implode(', ', array_map($this->formatAddress(...), $addresses));
    }

    private function encodeHeaderValue(string $value): string
    {
        if (preg_match('/[^\x20-\x7E]/', $value) !== 1) {
            return $value;
        }

        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
